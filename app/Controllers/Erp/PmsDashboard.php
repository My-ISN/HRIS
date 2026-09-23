<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\PerformanceWeightModel;
use App\Models\KpaModel;
use App\Models\KpaoptionsModel;
use App\Models\ConstantsModel;
use App\Models\TrackgoalsModel;
use App\Models\GoalOwnerModel;
use App\Models\GoalMonthlyModel;

class PmsDashboard extends BaseController
{
    public function index()
    {
        $UsersModel  = new UsersModel();
        $SystemModel = new SystemModel();
        $WeightModel = new PerformanceWeightModel();
        $KpaModel = new KpaModel();
        $KpaoptionsModel = new KpaoptionsModel();
        $ConstantsModel = new ConstantsModel();
        $TrackgoalsModel = new TrackgoalsModel();
        $GoalOwnerModel = new GoalOwnerModel();
        $GoalMonthlyModel = new GoalMonthlyModel();
        $db = \Config\Database::connect();

        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $comp_id    = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
        $year       = (int) date('Y');
        $curr_month = (int) date('n');

        $weight = $WeightModel->where('company_id', $comp_id)->where('year', $year)->first();
        $performance_weight = $weight['performance_weight'] ?? 50;
        $competency_weight  = $weight['competency_weight'] ?? 50;

        // ── Semua assignment goal+owner company ini, gabung ke definisi goal ──
        $assignments = $db->table('ci_goal_owner go')
            ->select('go.tracking_id, go.owner_id, tg.subject, tg.direction, tg.calculation_method, tg.perspective, tg.level')
            ->join('ci_track_goals tg', 'tg.tracking_id = go.tracking_id')
            ->where('tg.company_id', $comp_id)
            ->get()->getResultArray();

        // ── Achievement per bulan (1-12) untuk tiap assignment, dipakai berulang di bawah ──
        $monthly_ach = []; // [idx assignment] => [month => ach|null]
        foreach ($assignments as $i => $a) {
            $rows = $GoalMonthlyModel->where('tracking_id', $a['tracking_id'])->where('owner_id', $a['owner_id'])->where('year', $year)->findAll();
            $by_month = [];
            foreach ($rows as $r) { $by_month[(int) $r['month']] = $r; }

            for ($m = 1; $m <= 12; $m++) {
                $row = $by_month[$m] ?? null;
                $monthly_ach[$i][$m] = $this->calc_achievement($row, $a['direction']);
            }
        }

        // ── 1. Chart tren bulanan: rata-rata achievement semua assignment, per bulan ──
        $trend = [];
        for ($m = 1; $m <= 12; $m++) {
            $vals = [];
            foreach ($monthly_ach as $ma) { if ($ma[$m] !== null) $vals[] = $ma[$m]; }
            $trend[] = !empty($vals) ? round(array_sum($vals) / count($vals), 2) : 0;
        }

        // ── 2. Gauge bulan berjalan + breakdown Perspective & Level ──
        $curr_vals = [];
        $persp_vals = ['finance' => [], 'customer' => [], 'internal_process' => [], 'learn_growth' => []];
        $level_vals = ['corporate' => [], 'division' => [], 'individu' => []];

        foreach ($assignments as $i => $a) {
            $v = $monthly_ach[$i][$curr_month];
            if ($v === null) continue;
            $curr_vals[] = $v;
            if (isset($persp_vals[$a['perspective']])) $persp_vals[$a['perspective']][] = $v;
            if (isset($level_vals[$a['level']])) $level_vals[$a['level']][] = $v;
        }
        $gauge_value = !empty($curr_vals) ? round(array_sum($curr_vals) / count($curr_vals), 2) : 0;

        $avg = function ($arr) { return !empty($arr) ? round(array_sum($arr) / count($arr), 2) : null; };
        $perspective_scores = [
            'Financial'         => $avg($persp_vals['finance']),
            'Customer'          => $avg($persp_vals['customer']),
            'Internal Process'  => $avg($persp_vals['internal_process']),
            'Learn & Growth'    => $avg($persp_vals['learn_growth']),
        ];
        $level_scores = [
            'Corporate' => $avg($level_vals['corporate']),
            'Division'  => $avg($level_vals['division']),
            'Individu'  => $avg($level_vals['individu']),
        ];

        // ── 3. Top Performers: rata-rata Achievement setahun per staff (Goal) + Competency ──
        $staff_list = $UsersModel->where('company_id', $comp_id)->where('user_type', 'staff')->findAll();
        $leaderboard = [];
        foreach ($staff_list as $stf) {
            $my_assignments = array_filter($assignments, function ($a) use ($stf) { return $a['owner_id'] == $stf['user_id']; });
            $year_achs = [];
            foreach ($my_assignments as $idx => $a) {
                $vals = array_filter($monthly_ach[$idx], function ($v) { return $v !== null; });
                if (!empty($vals)) $year_achs[] = array_sum($vals) / count($vals);
            }
            $perf_score = !empty($year_achs) ? round(array_sum($year_achs) / count($year_achs), 1) : 0;

            $appraisals = $KpaModel->where('company_id', $comp_id)->where('employee_id', $stf['user_id'])->findAll();
            $weighted_sum = 0; $weight_total = 0;
            foreach ($appraisals as $ap) {
                $opts = $KpaoptionsModel->where('appraisal_id', $ap['performance_appraisal_id'])->findAll();
                foreach ($opts as $o) {
                    $comp_row = $ConstantsModel->where('constants_id', $o['appraisal_option_id'])->first();
                    $w = (isset($comp_row['field_two']) && is_numeric($comp_row['field_two']) && $comp_row['field_two'] > 0) ? (float) $comp_row['field_two'] : 1;
                    $weighted_sum += $o['appraisal_option_value'] * $w;
                    $weight_total += $w;
                }
            }
            $comp_score_pct = $weight_total > 0 ? round(($weighted_sum / $weight_total) / 5 * 100, 1) : 0;
            $final_rating = round(($perf_score * $performance_weight / 100) + ($comp_score_pct * $competency_weight / 100), 1);

            $leaderboard[] = [
                'name' => trim($stf['first_name'] . ' ' . $stf['last_name']),
                'perf_score' => $perf_score,
                'comp_score' => $comp_score_pct,
                'final_rating' => $final_rating,
            ];
        }
        usort($leaderboard, function ($a, $b) { return $b['final_rating'] <=> $a['final_rating']; });

        // ── 4. Top Team Achievement: rata-rata setahun, dikelompokin per departemen owner ──
        $dept_rows = $db->table('ci_goal_owner go')
            ->select('go.tracking_id, go.owner_id, tg.direction, tg.calculation_method, d.department_name')
            ->join('ci_track_goals tg', 'tg.tracking_id = go.tracking_id')
            ->join('ci_erp_users_details ud', 'ud.user_id = go.owner_id', 'left')
            ->join('ci_departments d', 'd.department_id = ud.department_id', 'left')
            ->where('tg.company_id', $comp_id)
            ->get()->getResultArray();

        $teams = [];
        foreach ($dept_rows as $i => $r) {
            $idx = null;
            foreach ($assignments as $ai => $a) {
                if ($a['tracking_id'] == $r['tracking_id'] && $a['owner_id'] == $r['owner_id']) { $idx = $ai; break; }
            }
            if ($idx === null) continue;
            $vals = array_filter($monthly_ach[$idx], function ($v) { return $v !== null; });
            $ach = !empty($vals) ? array_sum($vals) / count($vals) : 0;

            $team_name = $r['department_name'] ?: 'Belum Ada Tim';
            if (!isset($teams[$team_name])) $teams[$team_name] = ['members' => [], 'sum' => 0, 'count' => 0];
            $teams[$team_name]['members'][$r['owner_id']] = true;
            $teams[$team_name]['sum'] += $ach;
            $teams[$team_name]['count']++;
        }
        $top_teams = [];
        foreach ($teams as $name => $t) {
            $top_teams[] = ['name' => $name, 'member_count' => count($t['members']), 'achievement' => $t['count'] ? round($t['sum'] / $t['count'], 2) : 0];
        }
        usort($top_teams, function ($a, $b) { return $b['achievement'] <=> $a['achievement']; });

        // ── 5. Top KPI Achievement: dikelompokin per Subject goal (gabung semua owner) ──
        $kpi_group = [];
        foreach ($assignments as $i => $a) {
            $vals = array_filter($monthly_ach[$i], function ($v) { return $v !== null; });
            $ach = !empty($vals) ? array_sum($vals) / count($vals) : 0;
            if (!isset($kpi_group[$a['subject']])) $kpi_group[$a['subject']] = ['sum' => 0, 'count' => 0];
            $kpi_group[$a['subject']]['sum'] += $ach;
            $kpi_group[$a['subject']]['count']++;
        }
        $top_kpi = [];
        foreach ($kpi_group as $subject => $g) {
            $top_kpi[] = ['subject' => $subject, 'achievement' => round($g['sum'] / $g['count'], 2)];
        }
        usort($top_kpi, function ($a, $b) { return $b['achievement'] <=> $a['achievement']; });

        $data['title'] = 'PMS Dashboard | ' . $xin_system['application_name'];
        $data['path_url'] = 'pms_dashboard';
        $data['leaderboard'] = $leaderboard;
        $data['performance_weight'] = $performance_weight;
        $data['competency_weight'] = $competency_weight;
        $data['company_avg'] = 0;
        $active_ratings = array_filter($leaderboard, function ($l) { return $l['perf_score'] > 0 || $l['comp_score'] > 0; });
        if (!empty($active_ratings)) {
            $data['company_avg'] = round(array_sum(array_column($active_ratings, 'final_rating')) / count($active_ratings), 1);
        }
        $data['trend'] = $trend;
        $data['gauge_value'] = $gauge_value;
        $data['perspective_scores'] = $perspective_scores;
        $data['level_scores'] = $level_scores;
        $data['top_teams'] = array_slice($top_teams, 0, 5);
        $data['top_kpi'] = array_slice($top_kpi, 0, 5);

        $data['subview'] = view('erp/talent/pms_dashboard', $data);
        return view('erp/layout/layout_main', $data);
    }

    private function calc_achievement($row, $direction) {
        if (!$row || $row['target_value'] === null || (float) $row['target_value'] == 0 || $row['actual_value'] === null) return null;
        $target = (float) $row['target_value'];
        $actual = (float) $row['actual_value'];

        if ($direction === 'low') {
            return round(($target / $actual) * 100, 2);
        } elseif ($direction === 'same') {
            return round(max(0, 100 - (abs($actual - $target) / $target * 100)), 2);
        }
        return round(($actual / $target) * 100, 2);
    }
}

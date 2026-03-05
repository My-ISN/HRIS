<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;

class MobileApi extends ResourceController
{
    use ResponseTrait;

    public function login()
    {
        $identifier = $this->request->getPost('identifier'); // email or username
        $password = $this->request->getPost('password');

        $db = \Config\Database::connect();

        $user = $db->table('ci_erp_users')
            ->groupStart()
            ->where('email', $identifier)
            ->orWhere('username', $identifier)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if ($user) {
            if (password_verify($password, $user['password'])) {
                return $this->respond([
                    'status' => true,
                    'message' => 'Login successful',
                    'data' => [
                        'id' => $user['user_id'],
                        'nama' => $user['first_name'] . ' ' . $user['last_name'],
                        'email' => $user['email'],
                        'username' => $user['username'],
                        'hp' => $user['contact_number'],
                        'level' => $user['user_type']
                    ]
                ], 200);
            } else {
                return $this->respond(['status' => false, 'message' => 'Wrong password'], 401);
            }
        } else {
            return $this->respond(['status' => false, 'message' => 'User not found'], 404);
        }
    }

    public function register_biometric()
    {
        $identifier = $this->request->getPost('identifier');
        $password   = $this->request->getPost('password');
        $token      = $this->request->getPost('biometric_token');
        $device     = $this->request->getPost('device_info');

        $db = \Config\Database::connect();

        $user = $db->table('ci_erp_users')
            ->groupStart()
            ->where('email', $identifier)
            ->orWhere('username', $identifier)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if (!$user || !password_verify($password, $user['password'])) {
            return $this->respond(['status' => false, 'message' => 'Credential tidak valid'], 401);
        }

        $user_id = $user['user_id'];
        $exist = $db->table('ci_erp_user_biometrics')->where('user_id', $user_id)->get()->getRowArray();

        if ($exist) {
            $db->table('ci_erp_user_biometrics')->where('user_id', $user_id)->update([
                'biometric_token' => $token,
                'device_info'     => $device,
                'created_at'      => date('Y-m-d H:i:s')
            ]);
        } else {
            $db->table('ci_erp_user_biometrics')->insert([
                'user_id'         => $user_id,
                'biometric_token' => $token,
                'device_info'     => $device
            ]);
        }

        return $this->respond(['status' => true, 'message' => 'Fingerprint berhasil didaftarkan'], 200);
    }

    public function login_biometric()
    {
        $token = $this->request->getPost('biometric_token');
        $db = \Config\Database::connect();

        $biometric = $db->table('ci_erp_user_biometrics')->where('biometric_token', $token)->get()->getRowArray();

        if (!$biometric) {
            return $this->respond(['status' => false, 'message' => 'Fingerprint belum terdaftar atau tidak valid'], 401);
        }

        $user = $db->table('ci_erp_users')->where('user_id', $biometric['user_id'])->get()->getRowArray();

        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);
        }

        return $this->respond([
            'status' => true,
            'message' => 'Login Fingerprint Berhasil',
            'data' => [
                'id'       => $user['user_id'],
                'nama'     => $user['first_name'] . ' ' . $user['last_name'],
                'email'    => $user['email'],
                'username' => $user['username'],
                'hp'       => $user['contact_number'],
                'level'    => $user['user_type']
            ]
        ], 200);
    }
}

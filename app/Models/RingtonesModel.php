<?php
namespace App\Models;

use CodeIgniter\Model;

class RingtonesModel extends Model {
	protected $table = "ci_ringtones";
	
	protected $primaryKey = "id";
	
	protected $allowedFields = ['audio_name', 'audio_filename'];
}
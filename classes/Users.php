<?php
require_once('../config.php');
Class Users extends DBConnection {
	private $settings;
	public function __construct(){
		global $_settings;
		$this->settings = $_settings;
		parent::__construct();
	}
	public function __destruct(){
		parent::__destruct();
	}
	public function save_users(){
		extract($_POST);
		$data = '';
		$chk = $this->conn->query("SELECT * FROM `users` where email ='{$email}' ".($id>0 ? " and id!= '{$id}' " : ""))->num_rows;
		if($chk > 0){
			return 3;
			exit;
		}
		foreach($_POST as $k => $v){
			if(!in_array($k,array('id','password'))){
				if(!empty($data)) $data .=" , ";
				$data .= " {$k} = '{$v}' ";
			}
		}
		if(!empty($password)){
			$password = md5($password);
			if(!empty($data)) $data .=" , ";
			$data .= " `password` = '{$password}' ";
		}

		if(empty($id)){
			$qry = $this->conn->query("INSERT INTO users set {$data}");
			if($qry){
				$id = $this->conn->insert_id;
				$this->settings->set_flashdata('success','User Details successfully saved.');
				if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
					$fname = 'uploads/avatar-'.($id).'.png';
					$dir_path =base_app. $fname;
					$upload = $_FILES['img']['tmp_name'];
					$type = mime_content_type($upload);
					$allowed = array('image/png','image/jpeg');
					if(!in_array($type,$allowed)){
						$resp['msg']=" But Image failed to upload due to invalid file type.";
					}else{
						$new_height = 200; 
						$new_width = 200; 
				
						list($width, $height) = getimagesize($upload);
						$t_image = imagecreatetruecolor($new_width, $new_height);
						imagealphablending( $t_image, false );
						imagesavealpha( $t_image, true );
						$gdImg = ($type == 'image/png')? imagecreatefrompng($upload) : imagecreatefromjpeg($upload);
						imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
						if($gdImg){
								if(is_file($dir_path))
								unlink($dir_path);
								$uploaded_img = imagepng($t_image,$dir_path);
								imagedestroy($gdImg);
								imagedestroy($t_image);
								if(isset($uploaded_img) && $uploaded_img == true){
									$qry = $this->conn->query("UPDATE users set avatar = concat('{$fname}','?v=',unix_timestamp(CURRENT_TIMESTAMP)) where id = '$id' ");
								}
						}else{
						$resp['msg']=" But Image failed to upload due to unkown reason.";
						}
					}
					
				}
				return 1;
			}else{
				return 2;
			}

		}else{
			$qry = $this->conn->query("UPDATE users set $data where id = {$id}");
			if($qry){
				$this->settings->set_flashdata('success','User Details successfully updated.');
				foreach($_POST as $k => $v){
					if($k != 'id'){
						if(!empty($data)) $data .=" , ";
						$this->settings->set_userdata($k,$v);
					}
				}
				if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
					$fname = 'uploads/avatar-'.($id).'.png';
					$dir_path =base_app. $fname;
					$upload = $_FILES['img']['tmp_name'];
					$type = mime_content_type($upload);
					$allowed = array('image/png','image/jpeg');
					if(!in_array($type,$allowed)){
						$resp['msg']=" But Image failed to upload due to invalid file type.";
					}else{
						$new_height = 200; 
						$new_width = 200; 
				
						list($width, $height) = getimagesize($upload);
						$t_image = imagecreatetruecolor($new_width, $new_height);
						imagealphablending( $t_image, false );
						imagesavealpha( $t_image, true );
						$gdImg = ($type == 'image/png')? imagecreatefrompng($upload) : imagecreatefromjpeg($upload);
						imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
						if($gdImg){
								if(is_file($dir_path))
								unlink($dir_path);
								$uploaded_img = imagepng($t_image,$dir_path);
								imagedestroy($gdImg);
								imagedestroy($t_image);
								if(isset($uploaded_img) && $uploaded_img == true){
									$qry = $this->conn->query("UPDATE users set avatar = concat('{$fname}','?v=',unix_timestamp(CURRENT_TIMESTAMP)) where id = '$id' ");
									if($this->settings->userdata('id') == $id && $this->settings->userdata('login_type') == 1)
										$this->settings->set_userdata('avatar',$fname."?v=".(time()));
								}
						}else{
						$resp['msg']=" But Image failed to upload due to unkown reason.";
						}
					}
					
				}

				return 1;
			}else{
				return "UPDATE users set $data where id = {$id}";
			}
			
		}
	}
	public function delete_users(){
		extract($_POST);
		$avatar = $this->conn->query("SELECT avatar FROM users where id = '{$id}'")->fetch_array()['avatar'];
		$qry = $this->conn->query("DELETE FROM users where id = $id");
		if($qry){
			$this->settings->set_flashdata('success','User Details successfully deleted.');
			if(is_file(base_app.$avatar))
				unlink(base_app.$avatar);
			$resp['status'] = 'success';
		}else{
			$resp['status'] = 'failed';
		}
		return json_encode($resp);
	}
	

	public function save_vendor() {
    $resp = ['status' => 'failed', 'msg' => 'Unknown error'];

    try {
        // Handle password (use bcrypt)
        if (!empty($_POST['password'])) {
            $_POST['password'] = md5($_POST['password']);
        } else {
            unset($_POST['password']);
        }

        // Generate vendor code if new record
        if (empty($_POST['id'])) {
            $prefix = date('Ym-');
            $code = sprintf("%'.05d", 1);
            while (true) {
                $stmt = $this->conn->prepare("SELECT COUNT(*) FROM vendor_list WHERE code = ?");
                $newCode = $prefix . $code;
                $stmt->bind_param("s", $newCode);
                $stmt->execute();
                $stmt->bind_result($count);
                $stmt->fetch();
                $stmt->close();

                if ($count > 0) {
                    $code = sprintf("%'.05d", (int)$code + 1);
                } else {
                    break;
                }
            }
            $_POST['code'] = $prefix . $code;
        }

        // Check old password match if updating
        if (isset($_POST['oldpassword']) && !empty($_POST['id'])) {
            $stmt = $this->conn->prepare("SELECT password FROM vendor_list WHERE id = ?");
            $stmt->bind_param("i", $_POST['id']);
            $stmt->execute();
            $stmt->bind_result($current_pass);
            $stmt->fetch();
            $stmt->close();

            if (!password_verify($_POST['oldpassword'], $current_pass)) {
                return json_encode([
                    'status' => 'failed',
                    'msg' => 'Incorrect Current Password'
                ]);
            }
        }

        // Build data for insert/update
        $data = [];
        $types = "";
        $values = [];

        foreach ($_POST as $k => $v) {
            if (!in_array($k, ['id', 'cpassword', 'oldpassword']) && !is_array($v)) {
                $data[] = "`$k` = ?";
                $types .= "s";
                $values[] = $v;
            }
        }

        if (empty($data)) {
            throw new Exception("No valid data to insert/update.");
        }

        // Check if Email exists (removed delete_flag for compatibility)
        $sqlCheck = "SELECT COUNT(*) FROM vendor_list WHERE email = ?";
        if (!empty($_POST['id'])) {
            $sqlCheck .= " AND id != ?";
        }
        $stmt = $this->conn->prepare($sqlCheck);
        if (!empty($_POST['id'])) {
            $stmt->bind_param("si", $_POST['email'], $_POST['id']);
        } else {
            $stmt->bind_param("s", $_POST['email']);
        }
        $stmt->execute();
        $stmt->bind_result($check);
        $stmt->fetch();
        $stmt->close();

        if ($check > 0) {
            return json_encode([
                'status' => 'failed',
                'msg' => 'Account with such email already exists'
            ]);
        }

        // Insert or Update
        if (empty($_POST['id'])) {
            $sql = "INSERT INTO vendor_list SET " . implode(", ", $data);
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param($types, ...$values);
        } else {
            $sql = "UPDATE vendor_list SET " . implode(", ", $data) . " WHERE id = ?";
            $types .= "i";
            $values[] = $_POST['id'];
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param($types, ...$values);
        }

        $save = $stmt->execute();
        if (!$save) {
            throw new Exception("Database error: " . $stmt->error);
        }

        $vid = empty($_POST['id']) ? $this->conn->insert_id : $_POST['id'];
        $stmt->close();

        // Handle image upload (vendor logo)
        if (isset($_FILES['img']) && is_uploaded_file($_FILES['img']['tmp_name'])) {
            $upload = $_FILES['img']['tmp_name'];
            $type   = mime_content_type($upload);
            $allowed = ['image/png', 'image/jpeg'];

            if (!in_array($type, $allowed)) {
                $resp['msg'] = "Vendor saved, but image upload failed: invalid file type.";
            } else {
                $uploadDir = base_app . "uploads/vendors";
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $fname    = 'uploads/vendors/' . $vid . '.png';
                $dir_path = base_app . $fname;

                // Resize to standard dimensions
                $new_width  = 200;
                $new_height = 200;

                list($width, $height) = getimagesize($upload);

                $t_image = imagecreatetruecolor($new_width, $new_height);
                imagealphablending($t_image, false);
                imagesavealpha($t_image, true);

                $gdImg = ($type === 'image/png') ? imagecreatefrompng($upload) : imagecreatefromjpeg($upload);

                if ($gdImg) {
                    imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, 
                                       $new_width, $new_height, $width, $height);

                    if (is_file($dir_path)) {
                        unlink($dir_path);
                    }

                    if (imagepng($t_image, $dir_path)) {
                        $stmt = $this->conn->prepare("
                            UPDATE vendor_list 
                            SET avatar = CONCAT(?, '?v=', UNIX_TIMESTAMP(CURRENT_TIMESTAMP)) 
                            WHERE id = ?
                        ");
                        $stmt->bind_param("si", $fname, $vid);
                        $stmt->execute();
                        $stmt->close();

                        if ($this->settings->userdata('id') == $vid && 
                            $this->settings->userdata('login_type') == 2) {
                            $this->settings->set_userdata('avatar', $fname . "?v=" . time());
                        }
                    } else {
                        $resp['msg'] = "Vendor saved, but image failed to save on server.";
                    }

                    imagedestroy($gdImg);
                    imagedestroy($t_image);
                } else {
                    $resp['msg'] = "Vendor saved, but image upload failed: corrupted file.";
                }
            }
        }

        $resp['status'] = "success";
        $resp['msg'] = empty($_POST['id']) ? "Vendor account registered successfully." : "Vendor account updated successfully.";
        $this->settings->set_flashdata('success', $resp['msg']);

    } catch (Exception $e) {
        $resp['status'] = "failed";
        $resp['msg'] = $e->getMessage();
    }

    return json_encode($resp);
}


	public function delete_vendor(){
		extract($_POST);
		$qry = $this->conn->query("UPDATE vendor_list set delete_flag = 1 where id = $id");
		if($qry){
			$this->settings->set_flashdata('success',' Vendor Details successfully deleted.');
			$resp['status'] = 'success';
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occured while deleting the data.';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	public function save_client(){
		if(!empty($_POST['password']))
		$_POST['password'] = md5($_POST['password']);
		else
		unset($_POST['password']);
		if(empty($_POST['id'])){
			$prefix = date('Ym-');
			$code = sprintf("%'.05d",1);
			while(true){
				$check = $this->conn->query("SELECT * FROM `client_list` where code = '{$prefix}{$code}'")->num_rows;
				if($check > 0){
					$code = sprintf("%'.05d",ceil($code) + 1);
				}else{
					break;
				}
			}
			$_POST['code'] = $prefix.$code;
		}
		extract($_POST);
		if(isset($oldpassword) && !empty($id)){
			$current_pass = $this->conn->query("SELECT * FROM `client_list` where id = '{$id}'")->fetch_array()['password'];
			if(md5($oldpassword) != $current_pass){
				$resp['status'] = 'failed';
				$resp['msg'] = ' Incorrect Current Password';
				return json_encode($resp);
				exit;
			}
		}
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k,['id','cpassword','oldpassword']) && !is_array($_POST[$k])){
				$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=", ";
				$data.="`{$k}`='{$v}'";
			}
		}
		$check  = $this->conn->query("SELECT * FROM `client_list` where email = '{$email}' and delete_flag = 0 ".(!empty($id) ? " and id !='{$id}'" : ''))->num_rows;
		if($check > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = " Email already exists";
		}else{
			if(empty($id)){
				$sql = "INSERT INTO `client_list` set {$data}";
			}else{
				$sql = "UPDATE `client_list` set {$data} where id = '{$id}'";
			}
			$save = $this->conn->query($sql);
			if($save){
				$resp['status'] = "success";
				$vid = empty($id) ? $this->conn->insert_id : $id;
				if(empty($id)){
					if(strpos($_SERVER['HTTP_REFERER'], 'client/register.php') > -1){
						$resp['msg'] = " Your account has been registered successfully.";
					}else{
						$resp['msg'] = " Client's Account has been registered successfully.";
					}
				}else{
					if($this->settings->userdata('login_type') == 3){
						$resp['msg'] = " Your account details has been updated successfully.";
					}else{
						$resp['msg'] = " Client's Account Details has been updated successfully.";
					}	
				}

				if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
					if(!is_dir(base_app."uploads/clients"))
					mkdir(base_app."uploads/clients");
					$fname = 'uploads/clients/'.($vid).'.png';
					$dir_path =base_app. $fname;
					$upload = $_FILES['img']['tmp_name'];
					$type = mime_content_type($upload);
					$allowed = array('image/png','image/jpeg');
					if(!in_array($type,$allowed)){
						$resp['msg'].=" But Image failed to upload due to invalid file type.";
					}else{
						$new_height = 200; 
						$new_width = 200; 
				
						list($width, $height) = getimagesize($upload);
						$t_image = imagecreatetruecolor($new_width, $new_height);
						imagealphablending( $t_image, false );
						imagesavealpha( $t_image, true );
						$gdImg = ($type == 'image/png')? imagecreatefrompng($upload) : imagecreatefromjpeg($upload);
						imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
						if($gdImg){
								if(is_file($dir_path))
								unlink($dir_path);
								$uploaded_img = imagepng($t_image,$dir_path);
								imagedestroy($gdImg);
								imagedestroy($t_image);
								if($uploaded_img){
									$qry = $this->conn->query("UPDATE `client_list` set avatar = concat('{$fname}','?v=',unix_timestamp(CURRENT_TIMESTAMP)) where id = '$vid' ");
									if($this->settings->userdata('id') == $id && $this->settings->userdata('login_type') == 2)
										$this->settings->set_userdata('avatar',$fname."?v=".(time()));
								}
						}else{
						$resp['msg'].=" But Image failed to upload due to unkown reason.";
						}
					}
					
				}
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = " An error occure while saving the account details.";
				$resp['error'] = $this->conn->error;
			}
		}
		if($resp['status'] == 'success')
		$this->settings->set_flashdata('success',$resp['msg']);

		return json_encode($resp);
	}
	public function delete_client(){
		extract($_POST);
		$qry = $this->conn->query("UPDATE client_list set delete_flag = 1 where id = $id");
		if($qry){
			$this->settings->set_flashdata('success',' Client Details successfully deleted.');
			$resp['status'] = 'success';
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occured while deleting the data.';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
}

$users = new users();
$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
switch ($action) {
	case 'save':
		echo $users->save_users();
	break;
	case 'delete':
		echo $users->delete_users();
	break;
	case 'save_vendor':
		echo $users->save_vendor();
	break;
	case 'delete_vendor':
		echo $users->delete_vendor();
	break;
	case 'save_client':
		echo $users->save_client();
	break;
	case 'delete_client':
		echo $users->delete_client();
	default:
		// echo $sysset->index();
		break;
}
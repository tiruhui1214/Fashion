<?php
declare(strict_types=1);
class FormValidationException extends InvalidArgumentException {
 public array $errors;public ?int $itemId;
 public function __construct(string $message,array $errors=[],?int $itemId=null){parent::__construct($message);$this->errors=$errors;$this->itemId=$itemId;}
}

function string_password_field(string $field): string {
 $value = $_POST[$field] ?? null;
 return is_string($value) ? $value : '';
}

function new_password_hash(string $password,string $confirm): string {
 $error = null;
 if(strlen($password)<8) $error='At least 8 characters are required.';
 elseif(strlen($password)>72) $error='Use 72 characters or fewer.';
 elseif(!preg_match('/^[!-~]+$/D',$password)||preg_match('/[0-9]/',$password)) $error='Use English letters and symbols only, without numbers or spaces.';
 elseif(!preg_match('/[A-Z]/',$password)||!preg_match('/[a-z]/',$password)||!preg_match('/[^A-Za-z]/',$password)) $error='Include uppercase, lowercase and a symbol.';
 else {
    $letters=strtolower(preg_replace('/[^A-Za-z]/','',$password));
    if(preg_match('/^(.+)\1+$/D',strtolower($password))||preg_match('/^(.+)\1+$/D',$letters)||
        in_array($letters,['password','passwordpassword','qwerty','qwertyuiop','qwertyuiopasdfgh','letmein','letmeinletmeinletmein','welcome','admin','administrator','iloveyou','changeme','abc','abcdefgh','asdfgh','hifive'],true))
        $error='Avoid common or repeated passwords.';
 }
 if($error!==null)throw new FormValidationException($error,['password'=>$error]);
 if(!hash_equals($password,$confirm))throw new FormValidationException('Passwords do not match.',['confirm_password'=>'Enter the same password again.']);
 return password_hash($password,PASSWORD_DEFAULT);
}

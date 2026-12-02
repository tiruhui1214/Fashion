<?php
declare(strict_types=1);
class FormValidationException extends InvalidArgumentException {
 public array $errors;public ?int $itemId;
 public function __construct(string $message,array $errors=[],?int $itemId=null){parent::__construct($message);$this->errors=$errors;$this->itemId=$itemId;}
}

function new_password_hash(string $password,string $confirm): string {
 if(mb_strlen($password)<15)throw new FormValidationException('Use at least 15 characters for your new password.',['password'=>'Use at least 15 characters. A passphrase is welcome.']);
 if(strlen($password)>72)throw new FormValidationException('Your password is too long. Use fewer characters.',['password'=>'Password is too long. Try fewer characters.']);
 if(!hash_equals($password,$confirm))throw new FormValidationException('Passwords do not match.',['confirm_password'=>'Enter the same password again.']);
 if(preg_match('/^(.)\1+$/us',$password)||in_array(strtolower($password),['passwordpassword','123456789012345','qwertyuiopasdfgh','letmeinletmeinletmein'],true))throw new FormValidationException('Choose a less predictable password.',['password'=>'Avoid common or repeated passwords.']);
 return password_hash($password,PASSWORD_DEFAULT);
}

<?php
declare(strict_types=1);
class FormValidationException extends InvalidArgumentException {
 public array $errors;public ?int $itemId;
 public function __construct(string $message,array $errors=[],?int $itemId=null){parent::__construct($message);$this->errors=$errors;$this->itemId=$itemId;}
}

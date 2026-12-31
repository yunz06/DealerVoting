<?php

declare(strict_types=1);

namespace DealerVoting\App\Validators;

final class RegistrationValidator
{
    /** @return array{fullName:string,email:string,password:string,confirmation:string,errors:array<string,string>} */
    public static function validate(array $input): array
    {
        $rawName = $input['full_name'] ?? '';
        $rawEmail = $input['email'] ?? '';
        $rawPassword = $input['password'] ?? '';
        $rawConfirmation = $input['password_confirmation'] ?? '';
        $fullName = is_string($rawName) ? trim($rawName) : '';
        $email = is_string($rawEmail) ? strtolower(trim($rawEmail)) : '';
        $password = is_string($rawPassword) ? $rawPassword : '';
        $confirmation = is_string($rawConfirmation) ? $rawConfirmation : ''; 
        $errors = [];
        $nameLength = preg_match_all('/./us', $fullName, $unused);
        if ($fullName === '' || $nameLength === false || $nameLength < 2 || $nameLength > 150) {
            $errors['full_name'] = 'Họ tên phải từ 2 đến 150 ký tự.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $errors['email'] = 'Email không hợp lệ.';
        }
        if ($password === '' || strlen($password) > 72) {
            $errors['password'] = 'Mật khẩu không được để trống và tối đa 72 byte.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'Mật khẩu xác nhận không khớp.';
        }
        return compact('fullName', 'email', 'password', 'confirmation', 'errors');
    }
}

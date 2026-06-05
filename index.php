<?php

class UserValidator
{
    public static function validate(array $data): array
    {
        $errors = [];

        self::validateEmail($data['email'] ?? '', $errors);
        self::validatePassword($data['password'] ?? '', $errors);
        self::validatePhone($data['phone'] ?? '', $errors);
        self::validateBirthDate($data['birth_date'] ?? '', $errors);
        self::validateUsername($data['username'] ?? '', $errors);

        return $errors;
    }

    private static function validateEmail(string $email, array &$errors): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Некорректный email';
        }

        // Проверка БД
        // SELECT id FROM users WHERE email = ?
    }

    private static function validatePassword(string $password, array &$errors): void
    {
        if (mb_strlen($password) < 8) {
            $errors[] = 'Пароль должен содержать минимум 8 символов';
        }

        if (!preg_match('/[a-zA-Z]/u', $password)) {
            $errors[] = 'Нужны английские буквы';
        }

        if (!preg_match('/[а-яА-Я]/u', $password)) {
            $errors[] = 'Нужны русские буквы';
        }

        $month = date('F'); // June, July ...

        if (stripos($password, $month) === false) {
            $errors[] = 'Пароль должен содержать текущий месяц';
        }

        preg_match_all('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>\/?\\\\|]/', $password, $matches);

        if (count($matches[0]) < 2) {
            $errors[] = 'Минимум 2 спецсимвола';
        }

        if (preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>\/?\\\\|]{2,}/', $password)) {
            $errors[] = 'Спецсимволы не должны идти подряд';
        }

        if (preg_match('/(.)\1{3,}/', $password)) {
            $errors[] = 'Слишком много одинаковых символов подряд';
        }

        $common = ['123456', 'qwerty', 'password', 'admin'];

        foreach ($common as $word) {
            if (stripos($password, $word) !== false) {
                $errors[] = 'Содержит популярную комбинацию';
                break;
            }
        }
    }

    private static function validatePhone(string $phone, array &$errors): void
    {
        if (!preg_match('/^\+\d{1,3}\d+$/', preg_replace('/[\s\-\(\)]/', '', $phone))) {
            $errors[] = 'Некорректный телефон';
        }
    }

    private static function validateBirthDate(string $birthDate, array &$errors): void
    {
        $formats = ['d.m.Y', 'Y-m-d', 'd/m/Y'];

        $date = null;

        foreach ($formats as $format) {
            $tmp = DateTime::createFromFormat($format, $birthDate);

            if ($tmp !== false) {
                $date = $tmp;
                break;
            }
        }

        if (!$date) {
            $errors[] = 'Некорректная дата';
            return;
        }

        $now = new DateTime();

        if ($date > $now) {
            $errors[] = 'Дата рождения не может быть в будущем';
        }

        $age = $now->diff($date)->y;

        if ($age > 111) {
            $errors[] = 'Возраст не может быть больше 111 лет';
        }
    }

    private static function validateUsername(string $username, array &$errors): void
    {
        if (trim($username) === '') {
            $errors[] = 'Username обязателен';
        }

        if (preg_match('/\d/', $username)) {
            $errors[] = 'Username не должен содержать цифры';
        }

        // Проверка БД
        // SELECT id FROM users WHERE username = ?
    }
}
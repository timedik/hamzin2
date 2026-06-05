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
        self::validateGender(
            $data['gender'] ?? '',
            $data['birth_date'] ?? '',
            $errors
        );
        self::validateUsername($data['username'] ?? '', $errors);

        return $errors;
    }

    private static function validateEmail(string $email, array &$errors): void
    {
        if (empty($email)) {
            $errors['email'] = 'Email обязателен';
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Некорректный email';
        }

        /*
        Проверка уникальности в БД:

        SELECT id FROM users WHERE email = ?

        если найден пользователь:
        $errors['email'] = 'Email уже существует';
        */
    }

    private static function validatePassword(string $password, array &$errors): void
    {
        if (mb_strlen($password) < 8) {
            $errors['password'][] = 'Минимум 8 символов';
        }

        // Английские буквы
        if (!preg_match('/[a-zA-Z]/u', $password)) {
            $errors['password'][] = 'Нужна английская раскладка';
        }

        // Русские буквы
        if (!preg_match('/[а-яА-ЯёЁ]/u', $password)) {
            $errors['password'][] = 'Нужна русская раскладка';
        }

        // Текущий месяц на английском
        $currentMonth = date('F');

        if (stripos($password, $currentMonth) === false) {
            $errors['password'][] =
                "Пароль должен содержать месяц {$currentMonth}";
        }

        // Спецсимволы
        preg_match_all(
            '/[!@#$%^&*()_+\-=\[\]{};:\'",.<>\/?\\\\|]/',
            $password,
            $matches
        );

        if (count($matches[0]) < 2) {
            $errors['password'][] =
                'Минимум 2 специальных символа';
        }

        // Спецсимволы подряд
        if (
            preg_match(
                '/[!@#$%^&*()_+\-=\[\]{};:\'",.<>\/?\\\\|]{2,}/',
                $password
            )
        ) {
            $errors['password'][] =
                'Спецсимволы не должны идти подряд';
        }

        // Более 3 одинаковых символов подряд
        if (preg_match('/(.)\1{3,}/u', $password)) {
            $errors['password'][] =
                'Слишком много одинаковых символов подряд';
        }

        // Частые комбинации
        $forbidden = [
            '123456',
            'qwerty',
            'password',
            'admin',
            '111111',
            '000000'
        ];

        foreach ($forbidden as $item) {
            if (stripos($password, $item) !== false) {
                $errors['password'][] =
                    "Запрещенная комбинация: {$item}";
                break;
            }
        }
    }

    private static function validatePhone(string $phone, array &$errors): void
    {
        if (empty($phone)) {
            $errors['phone'] = 'Телефон обязателен';
            return;
        }

        $cleanPhone = preg_replace('/\D/', '', $phone);

        if (strlen($cleanPhone) < 10 || strlen($cleanPhone) > 15) {
            $errors['phone'] =
                'Телефон должен содержать от 10 до 15 цифр';
        }

        if (!str_starts_with(trim($phone), '+')) {
            $errors['phone'] =
                'Телефон должен начинаться с кода страны (+)';
        }
    }

    private static function validateBirthDate(
        string $birthDate,
        array &$errors
    ): void {
        if (empty($birthDate)) {
            $errors['birth_date'] =
                'Дата рождения обязательна';
            return;
        }

        $formats = [
            'd.m.Y',
            'd/m/Y',
            'Y-m-d',
            'm/d/Y'
        ];

        $date = null;

        foreach ($formats as $format) {
            $parsed = DateTime::createFromFormat(
                $format,
                $birthDate
            );

            if ($parsed !== false) {
                $date = $parsed;
                break;
            }
        }

        if (!$date) {
            $errors['birth_date'] =
                'Неверный формат даты';
            return;
        }

        $today = new DateTime();

        if ($date > $today) {
            $errors['birth_date'] =
                'Дата рождения не может быть в будущем';
            return;
        }

        $age = $today->diff($date)->y;

        if ($age > 111) {
            $errors['birth_date'] =
                'Возраст не может быть больше 111 лет';
        }
    }

    private static function validateGender(
        string $gender,
        string $birthDate,
        array &$errors
    ): void {

        if (empty($gender)) {
            $errors['gender'] = 'Пол обязателен';
            return;
        }

        $date = strtotime($birthDate);

        if (!$date) {
            return;
        }

        $age = date('Y') - date('Y', $date);

        if ($age < 18) {

            $allowed = [
                'мальчик',
                'девочка'
            ];

            if (!in_array(mb_strtolower($gender), $allowed)) {
                $errors['gender'] =
                    'Для несовершеннолетних: мальчик или девочка';
            }

        } else {

            $allowed = [
                'м',
                'ж',
                'мужчина',
                'женщина'
            ];

            if (!in_array(mb_strtolower($gender), $allowed)) {
                $errors['gender'] =
                    'Для взрослых: М, Ж, Мужчина или Женщина';
            }
        }
    }

    private static function validateUsername(
        string $username,
        array &$errors
    ): void {

        if (trim($username) === '') {
            $errors['username'] =
                'Username обязателен';
            return;
        }

        if (preg_match('/\d/', $username)) {
            $errors['username'] =
                'Username не должен содержать цифры';
        }

        /*
        Проверка уникальности:

        SELECT id FROM users WHERE username = ?

        если найден:
        $errors['username'] =
            'Username уже занят';
        */
    }

    public static function validateImage(
        array $file
    ): array {

        $errors = [];

        if (empty($file['name'])) {
            $errors[] = 'Файл не выбран';
            return $errors;
        }

        $allowedExtensions = [
            'jpg',
            'jpeg',
            'png',
            'webp'
        ];

        $extension = strtolower(
            pathinfo(
                $file['name'],
                PATHINFO_EXTENSION
            )
        );

        if (!in_array($extension, $allowedExtensions)) {
            $errors[] =
                'Разрешены только jpg, jpeg, png, webp';
        }

        $minSize = 10 * 1024;        // 10 КБ
        $maxSize = 5 * 1024 * 1024; // 5 МБ

        if ($file['size'] < $minSize) {
            $errors[] =
                'Файл слишком маленький';
        }

        if ($file['size'] > $maxSize) {
            $errors[] =
                'Файл слишком большой';
        }

        if (
            preg_match(
                '/[<>:"\/\\\\|?*]/',
                $file['name']
            )
        ) {
            $errors[] =
                'Недопустимые символы в имени файла';
        }

        return $errors;
    }
}
<?php

return [
    'required' => 'Поле :attribute обязательно для заполнения.',
    'required_with' => 'Поле :attribute обязательно для заполнения.',
    'required_if' => 'Поле :attribute обязательно для заполнения.',
    'email' => 'Поле :attribute должно быть корректным email.',
    'unique' => 'Такое значение поля :attribute уже существует.',
    'max' => ['string' => 'Поле :attribute не должно превышать :max символов.', 'numeric' => 'Поле :attribute не должно превышать :max.', 'file' => 'Размер :attribute не должен превышать :max КБ.'],
    'min' => ['string' => 'Поле :attribute должно содержать минимум :min символов.', 'numeric' => 'Поле :attribute должно быть не меньше :min.'],
    'numeric' => 'Поле :attribute должно быть числом.',
    'confirmed' => 'Подтверждение поля :attribute не совпадает.',
    'current_password' => 'Текущий пароль неверен.',
    'image' => 'Поле :attribute должно быть изображением.',
    'mimes' => 'Поле :attribute должно быть файлом типа: :values.',
    'file' => 'Поле :attribute должно быть файлом.',
    'in' => 'Выбранное значение поля :attribute неверно.',
    'exists' => 'Выбранное значение поля :attribute не найдено.',
    'regex' => 'Поле :attribute имеет неверный формат.',
    'password' => ['min' => 'Пароль должен содержать минимум :min символов.'],
    'attributes' => [
        'full_name' => 'Ф.И.О.', 'name' => 'Название', 'position' => 'Должность', 'employment' => 'Вид занятости', 'rate' => 'Ставка',
        'password' => 'Пароль', 'current_password' => 'Текущий пароль', 'role' => 'Роль', 'department_id' => 'Кафедра', 'image' => 'Фото', 'file' => 'Файл',
        'quota_professor' => 'Квота профессоров', 'quota_dotsent' => 'Квота доцентов', 'quota_katta' => 'Квота ст. преподавателей', 'quota_assistent' => 'Квота ассистентов',
    ],
];

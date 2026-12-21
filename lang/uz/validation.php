<?php

return [
    'required' => ':attribute maydoni to\'ldirilishi shart.',
    'required_with' => ':attribute maydoni to\'ldirilishi shart.',
    'required_if' => ':attribute maydoni to\'ldirilishi shart.',
    'email' => ':attribute to\'g\'ri email manzil bo\'lishi kerak.',
    'unique' => 'Bunday :attribute allaqachon mavjud.',
    'max' => ['string' => ':attribute :max belgidan oshmasligi kerak.', 'numeric' => ':attribute :max dan oshmasligi kerak.', 'file' => ':attribute :max KB dan oshmasligi kerak.'],
    'min' => ['string' => ':attribute kamida :min belgidan iborat bo\'lishi kerak.', 'numeric' => ':attribute kamida :min bo\'lishi kerak.'],
    'numeric' => ':attribute son bo\'lishi kerak.',
    'confirmed' => ':attribute tasdig\'i mos kelmadi.',
    'current_password' => 'Joriy parol noto\'g\'ri.',
    'image' => ':attribute rasm bo\'lishi kerak.',
    'mimes' => ':attribute quyidagi turdagi fayl bo\'lishi kerak: :values.',
    'file' => ':attribute fayl bo\'lishi kerak.',
    'in' => 'Tanlangan :attribute noto\'g\'ri.',
    'exists' => 'Tanlangan :attribute topilmadi.',
    'regex' => ':attribute formati noto\'g\'ri.',
    'password' => ['min' => 'Parol kamida :min belgidan iborat bo\'lishi kerak.'],
    'attributes' => [
        'full_name' => 'F.I.Sh.', 'name' => 'Nom', 'position' => 'Lavozim', 'employment' => 'Ish turi', 'rate' => 'Stavka',
        'password' => 'Parol', 'current_password' => 'Joriy parol', 'role' => 'Rol', 'department_id' => 'Kafedra', 'image' => 'Rasm', 'file' => 'Fayl',
        'quota_professor' => 'Professor kvotasi', 'quota_dotsent' => 'Dotsent kvotasi', 'quota_katta' => 'Katta o\'qituvchi kvotasi', 'quota_assistent' => 'Assistent kvotasi',
    ],
];

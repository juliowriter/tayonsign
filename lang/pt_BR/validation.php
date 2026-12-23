<?php

return [
    'required' => 'O campo :attribute é obrigatório.',
    'email' => 'Informe um e-mail válido.',
    'string' => 'O campo :attribute deve ser um texto.',
    'integer' => 'O campo :attribute deve ser um número inteiro.',
    'in' => 'O valor de :attribute não é válido.',
    'unique' => 'Este :attribute já está em uso.',
    'file' => 'O campo :attribute deve ser um arquivo.',
    'mimes' => 'O :attribute deve ser do tipo: :values.',
    'uploaded' => 'Não foi possível enviar o :attribute.',
    'max' => [
        'numeric' => 'O campo :attribute não pode ser maior que :max.',
        'file' => 'O :attribute não pode ter mais de :max KB.',
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
    ],
    'min' => [
        'numeric' => 'O campo :attribute deve ser pelo menos :min.',
        'string' => 'O campo :attribute deve ter pelo menos :min caracteres.',
    ],
    'attributes' => [
        'name' => 'nome', 'email' => 'e-mail', 'password' => 'senha', 'text' => 'lista', 'upload' => 'arquivo',
        'winnersCount' => 'número de ganhadores', 'listName' => 'nome', 'newPassword' => 'nova senha',
        'currentPassword' => 'senha atual', 'tokenInput' => 'token de API', 'newEntries' => 'participantes',
    ],
];

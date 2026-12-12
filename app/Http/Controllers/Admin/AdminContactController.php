<?php

namespace App\Http\Controllers\Admin;

use App\Models\Contact;
use Illuminate\Validation\Rule;

class AdminContactController extends AdminResourceController
{
    protected const MODEL = Contact::class;
    protected const RELATIONS = ['user:id,name'];
    protected const SEARCHABLE = ['subject', 'email', 'status'];

    protected function rules(bool $creating): array
    {
        $presence = $creating ? 'required' : 'sometimes';

        return [
            'name' => [$presence, 'string', 'max:120'], 'email' => [$presence, 'email', 'max:255'], 'subject' => [$presence, 'string', 'max:160'],
            'message' => [$presence, 'string', 'max:4000'], 'status' => [$presence, Rule::in(['new', 'read', 'replied', 'archived'])],
        ];
    }
}

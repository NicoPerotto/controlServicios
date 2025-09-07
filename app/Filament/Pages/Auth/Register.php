<?php
namespace App\Filament\Pages\Auth;

use App\Models\User;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Pages\Auth\Register as BaseRegister;
use Filament\Forms\Components\Component;
use Illuminate\Database\Eloquent\Model;

class Register extends BaseRegister
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent()
                    ->rules([
                        'string',
                        'min:8',
                        'regex:/^(?=.*[A-Z])(?=.*[!@#$%^&*(),.?":{}|<>]).+$/',
                    ]) // Reglas personalizadas
                    ->helperText('Debe tener al menos 8 caracteres, una mayúscula y un símbolo.'), // Mensaje de ayuda
                $this->getPasswordConfirmationFormComponent(),
                ]);
    }
    protected function handleRegistration(array $data): Model
    {
        $user = $this->getUserModel()::create($data);
        $user->assignRole('Supervisor');
        return $user;
    }
}

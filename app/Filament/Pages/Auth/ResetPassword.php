<?php
namespace App\Filament\Pages\Auth;


use Filament\Forms\Form;
use Filament\Pages\Auth\PasswordReset\ResetPassword as BaseResetPassword;


class ResetPassword extends BaseResetPassword
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent()
                ->label('Nuevo Password')
                    ->rules([
                        'string',
                        'min:8',
                        'regex:/^(?=.*[A-Z])(?=.*[!@#$%^&*(),.?":{}|<>]).+$/',
                    ]) // Reglas personalizadas
                    ->helperText('Debe tener al menos 8 caracteres, una mayúscula y un símbolo.'), // Mensaje de ayuda
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }
}

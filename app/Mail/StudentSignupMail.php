<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StudentSignupMail extends Mailable
{
    use Queueable, SerializesModels;

    public $email;
    public $signupLink;

    public function __construct($email, $signupLink)
    {
        $this->email = $email;
        $this->signupLink = $signupLink;
    }

    public function build()
    {
        return $this->subject('Complete Your Registration')
            ->view('emails.student_signup')
            ->with([
                'signupLink' => $this->signupLink,
            ]);
    }
}

<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StudentAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public $student;

    public function __construct($student)
    {
        $this->student = $student;
    }

    public function build()
    {
        return $this->subject('You Have Been Assigned to a Team Member')
            ->view('emails.student_assigned')
            ->with([
                'teamMemberName' => $this->student->createdBy->name,
                'studentName' => $this->student->name,
            ]);
    }
}

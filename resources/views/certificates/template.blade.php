<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Certificate of Completion</title>
    <style>
        body {
            text-align: center;
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
        }

        .certificate {
            border: 10px solid #007BFF;
            padding: 50px;
            margin: 50px auto;
            width: 80%;
            max-width: 800px;
        }

        h1 {
            font-size: 50px;
            margin: 20px 0;
        }

        .details {
            font-size: 20px;
            margin: 20px 0;
        }

        .signature {
            margin-top: 50px;
        }
    </style>
</head>

<body>
    <div class="certificate">
        <h1>Certificate of Completion</h1>
        <p class="details">
            This certifies that <strong>{{ $user_name }}</strong><br>
            has successfully completed the course<br>
            <strong>{{ $course_name }}</strong><br>
            on {{ $completion_date }}.
        </p>
        <div class="signature">
            <p>Authorized Signature</p>
            <p>_________________________</p>
        </div>
    </div>
</body>

</html>

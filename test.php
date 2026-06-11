<?php
session_start();
if (
    !isset($_SESSION['user_id']) &&
    !isset($_SESSION['guest'])
) {
    header("Location: index.php");
    exit;
}

include 'MMheader.php';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career Test Selection</title>

    <style>
        *{
            box-sizing: border-box;
        }

        body{
            font-family: 'DM Sans', sans-serif;
            background-color: #c9b097;
            padding-bottom:20px;
        }

        .container{
            padding: 40px 60px;
        }

        h1{
            margin: 0;
            font-size: 22px;
        }

        p{
            font-size: 16px;
            color: #6b6262;
            margin-top: 8px;
        }

        .card-container{
            display: flex;
            gap: clamp(24px, 5vw, 100px);
            margin: 50px 30px 0 30px;
            justify-content: center;
            align-items: stretch;
            text-align: center;
            flex-wrap: wrap;
        }

        .card{
            flex: 1 1 220px;
            width: 320px;
            padding: 40px;
            border-radius: 15px;
            cursor: pointer;
            text-decoration: none;
            transition: 0.3s;
            background-color: #C5C6C7;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .card:hover{
            transform: translateY(-5px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .card h2{
            margin-top: 0;
            font-size: 28px;
            font-weight: 700;
            color: #000;
        }

        .time{
            margin-top: 20px;
            font-size: 14px;
            color: #374151;
            text-align:center;
        }

        @media screen and (max-width: 640px){
            .container{
                padding-left: 16px;
                padding-right: 16px;
            }

            .card-container{
                flex-direction: column;
                align-items: center;
                gap: 60px;
                margin: 30px;
            }

            .card{
                width: 100%;
                max-width: 100%;
                padding: 25px;
            }

            h1{
                font-size: 22px;
            }

            p{
                font-size: 14px;
            }

            .card h2{
                font-size: 20px;
            }

            .time{
                font-size: 13px;
            }

        }
    </style>
</head>
<body>

<div class="container">
    <h1>Career Test</h1>
    <p>Select Test Type to Take</p>

    <div class="card-container">

        <a href="test_question.php?type=quick" class="card quick">
            <h2>⚡ Quick Test</h2>
            <p>Fast but less accurate</p>
            <div class="time">
                Estimated Finish Time:<br>
                30 - 50 Minutes
            </div>
        </a>

        <a href="test_question.php?type=advanced" class="card advanced">
            <h2>📄 Advanced Test</h2>
            <p>Takes more time but more accurate</p>
            <div class="time">
                Estimated Finish Time:<br>
                90 - 120 Minutes
            </div>
        </a>

    </div>
</div>

</body>
</html>
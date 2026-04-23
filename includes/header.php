<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
    <title>QuizMaster</title>
    <link rel="stylesheet" href="../assets/style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* Navbar / Header */
        .navbar {
            background: linear-gradient(135deg, #000000, #380173);
            color: white;
            padding: 18px 30px;
            font-size: 24px;
            font-weight: 600;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
            border-radius: 0 0 15px 15px;
            margin-bottom: 30px;
            letter-spacing: 1px;
        }

                    /* Navbar layout */
            .nav-content {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 12px;
            }

            /* Logo */
            .logo {
                width: 45px;
                height: 45px;
                object-fit: contain;
            }

            /* Brand text */
            .brand {
                font-size: 24px;
                font-weight: 600;
                letter-spacing: 1px;
            }

       

        /* Main container padding */
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 20px;
            font-family: "Segoe UI", sans-serif;
        }

        /* Optional: animate navbar on load */
        @keyframes slideDown {
            0% { transform: translateY(-50px); opacity: 0; }
            100% { transform: translateY(0); opacity: 1; }
        }

        .navbar {
            animation: slideDown 0.6s ease-out;
        }
         @media (max-width: 992px) {
        .navbar {
            font-size: 20px;
            padding: 15px 20px;
        }

        .container {
            max-width: 95%;
        }
    }

    /* Mobile Devices */
    @media (max-width: 768px) {
        .navbar {
            font-size: 18px;
            padding: 12px 15px;
            border-radius: 0;
        }

        .container {
            padding: 0 15px;
        }
    }

    /* Small Phones */
    @media (max-width: 480px) {
        .navbar {
            font-size: 16px;
            padding: 10px;
            letter-spacing: 0.5px;
        }

        .container {
            padding: 0 10px;
        }
    }
    @media (max-width: 768px) {
    .logo {
        width: 35px;
        height: 35px;
    }

    .brand {
        font-size: 18px;
    }
}

@media (max-width: 480px) {
    .logo {
        width: 30px;
        height: 30px;
    }

    .brand {
        font-size: 16px;
    }
}
    </style>
</head>
<body>

<div class="navbar">
    <div class="nav-content">
        <img src="../logo.png" alt="Logo" class="logo" style="filter: drop-shadow(0 0 6px rgba(180,140,60,0.4));">
        <span class="brand">QuizMaster</span>
    </div>
</div>

<div class="container">
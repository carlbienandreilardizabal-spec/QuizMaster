<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<style>
    /* ===========================
   QUIZMASTER FOOTER
=========================== */

.qm-footer {
    background: linear-gradient(135deg, #1e1b4b, #3b0764);
    color: #ffffff;
    padding: 50px 20px 20px;
    margin-top: 60px;
}

.footer-container {
    max-width: 1200px;
    margin: auto;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 40px;
}

.footer-section h3 {
    margin-bottom: 15px;
    font-size: 18px;
    font-weight: 600;
}

.footer-logo {
    font-size: 24px;
    margin-bottom: 15px;
}

.footer-text {
    font-size: 14px;
    line-height: 1.6;
    opacity: 0.85;
}

.footer-section ul {
    list-style: none;
    padding: 0;
}

.footer-section ul li {
    margin-bottom: 10px;
}

.footer-section ul li a {
    text-decoration: none;
    color: #d1d5db;
    font-size: 14px;
    transition: 0.3s;
}

.footer-section ul li a:hover {
    color: #ffffff;
    padding-left: 5px;
}

.social-icons a {
    font-size: 22px;
    margin-right: 10px;
    text-decoration: none;
    transition: 0.3s;
}

.social-icons a:hover {
    transform: scale(1.2);
}

.footer-bottom {
    text-align: center;
    margin-top: 40px;
    padding-top: 20px;
    border-top: 1px solid rgba(255,255,255,0.2);
    font-size: 13px;
    opacity: 0.7;
}
</style>
<body>


    <div class="footer-bottom">
        © <?php echo date("Y"); ?> QuizMaster. All Rights Reserved.
    </div>
</footer>
</body>
</html>

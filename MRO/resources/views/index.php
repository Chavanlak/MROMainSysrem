<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Maintenance</title>

<!-- ฟอนต์สวยจาก Google -->
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: "Prompt", "Inter", sans-serif;
    }

    /* พื้นหลังแบบ Gradient หรู + เอฟเฟกต์เคลื่อนไหว */
    body {
        height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        padding: 20px;
        color: white;
        background: linear-gradient(135deg, #0a0f2d, #1e3a8a, #4338ca);
        background-size: 300% 300%;
        animation: gradientMove 10s ease infinite;
    }

    @keyframes gradientMove {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    /* ข้อความกลางหน้า */
    h1 {
        font-size: 42px;
        font-weight: 600;
        margin-bottom: 16px;
        text-shadow: 0 5px 18px rgba(0,0,0,0.4);
    }

    p {
        font-size: 18px;
        opacity: 0.95;
        line-height: 1.7;
        text-shadow: 0 4px 10px rgba(0,0,0,0.35);
        margin-bottom: 10px;
    }

    .divider {
        width: 60%;
        height: 1px;
        background: rgba(255,255,255,0.4);
        margin: 20px auto;
    }

    /* Responsive */
    @media (max-width: 480px) {
        h1 { font-size: 32px; }
        p  { font-size: 15px; }
        .divider { width: 80%; }
    }
</style>
</head>

<body>

    <h1>🔧 ปิดปรับปรุงระบบชั่วคราว เวลา 10.00-13.00 น.</h1>
    <p>กรุณากลับมาใหม่อีกครั้ง<br></p>
  
    <div class="divider"></div>


</body>
</html>

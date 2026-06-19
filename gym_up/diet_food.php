<?php
require_once 'config.php';
require_once 'includes/auth.php';
require_login();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <script>
        if(localStorage.getItem("gym_theme")==="light"){
            document.documentElement.classList.add("light-mode");
        }
    </script>

    <title>Diet & Food</title>

    <link rel="stylesheet" href="assets/diet.css">
    <link rel="stylesheet" href="assets/style.css">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

</head>

<body>

<div class="app-container">

    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">

        <div class="diet-page">

            <div class="diet-top">
                <h1 class="page-title">Diet & Food</h1>
            </div>

            <div class="diet-wrapper">

                <div class="diet-card">

                    <!-- Header -->
                    <div class="diet-header">

                        <div class="diet-icon">
                            <i class="fa-solid fa-dumbbell"></i>
                        </div>

                        <div>
                            <h2>Trainer Assigned Diet Plan</h2>
                            <p>Healthy Nutrition Schedule</p>
                        </div>

                    </div>

                    <!-- Breakfast -->
                    <div class="meal-box breakfast">

                        <div class="meal-left">

                            <div class="meal-image">
                                🍳
                            </div>

                            <div>
                                <h3>Breakfast</h3>
                                <p>Oats, Milk, Banana</p>
                            </div>

                        </div>

                        <i class="fa-regular fa-sun meal-right-icon"></i>

                    </div>

                    <!-- Lunch -->
                    <div class="meal-box lunch">

                        <div class="meal-left">

                            <div class="meal-image">
                                🍛
                            </div>

                            <div>
                                <h3>Lunch</h3>
                                <p>Rice, Chicken, Vegetables</p>
                            </div>

                        </div>

                        <i class="fa-solid fa-utensils meal-right-icon"></i>

                    </div>

                    <!-- Dinner -->
                    <div class="meal-box dinner">

                        <div class="meal-left">

                            <div class="meal-image">
                                🥗
                            </div>

                            <div>
                                <h3>Dinner</h3>
                                <p>Salad, Egg, Soup</p>
                            </div>

                        </div>

                        <i class="fa-regular fa-moon meal-right-icon"></i>

                    </div>

                    <!-- Footer -->
                    <div class="diet-footer">

                        <i class="fa-solid fa-circle-info"></i>

                        <p>
                            Follow this plan consistently for a healthier and stronger you!
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<script src="assets/theme.js"></script>

</body>
</html>
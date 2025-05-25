<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: ../login.php");
    exit;
}

// Check if user is not admin
if($_SESSION["role"] === "admin"){
    header("location: ../admin/index.php");
    exit;
}

require_once "../includes/config.php";
require_once "../includes/subscription_checker.php";

// Get plan from URL
$plan = isset($_GET['plan']) ? $_GET['plan'] : '';

// Validate plan
$valid_plans = array('weight_loss', 'muscle_gain', 'maintenance');
if(!in_array($plan, $valid_plans)){
    header("location: nutrition.php");
    exit;
}

// Get user's current subscription
$current_subscription = null;
$sql = "SELECT * FROM subscriptions WHERE user_id = ? AND status = 'active' ORDER BY end_date DESC LIMIT 1";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["id"]);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if($row = mysqli_fetch_assoc($result)){
        $current_subscription = $row;
    }
    mysqli_stmt_close($stmt);
}

// Check if user has access to premium plans
if(!$current_subscription && $plan !== 'maintenance'){
    header("location: nutrition.php");
    exit;
}

// Get meal plans
$meal_plans = array(
    'weight_loss' => array(
        'name' => 'Weight Loss Plan',
        'description' => 'A calorie-controlled meal plan designed for healthy weight loss',
        'calories' => '1500-1800',
        'meals' => '5 meals/day',
        'meals_list' => array(
            array(
                'name' => 'Breakfast',
                'time' => '7:00 AM',
                'foods' => array(
                    'Oatmeal with berries and nuts',
                    'Greek yogurt with honey',
                    'Green tea'
                ),
                'calories' => 350
            ),
            array(
                'name' => 'Morning Snack',
                'time' => '10:00 AM',
                'foods' => array(
                    'Apple with almond butter',
                    'Handful of mixed nuts'
                ),
                'calories' => 200
            ),
            array(
                'name' => 'Lunch',
                'time' => '1:00 PM',
                'foods' => array(
                    'Grilled chicken salad',
                    'Quinoa',
                    'Mixed vegetables',
                    'Olive oil dressing'
                ),
                'calories' => 450
            ),
            array(
                'name' => 'Afternoon Snack',
                'time' => '4:00 PM',
                'foods' => array(
                    'Protein smoothie',
                    'Rice cakes'
                ),
                'calories' => 250
            ),
            array(
                'name' => 'Dinner',
                'time' => '7:00 PM',
                'foods' => array(
                    'Baked fish',
                    'Steamed vegetables',
                    'Brown rice',
                    'Herbal tea'
                ),
                'calories' => 450
            )
        )
    ),
    'muscle_gain' => array(
        'name' => 'Muscle Gain Plan',
        'description' => 'A high-protein meal plan to support muscle growth and recovery',
        'calories' => '2500-3000',
        'meals' => '6 meals/day',
        'meals_list' => array(
            array(
                'name' => 'Breakfast',
                'time' => '7:00 AM',
                'foods' => array(
                    'Protein pancakes',
                    'Banana',
                    'Almond milk',
                    'Protein shake'
                ),
                'calories' => 600
            ),
            array(
                'name' => 'Morning Snack',
                'time' => '10:00 AM',
                'foods' => array(
                    'Greek yogurt with granola',
                    'Mixed nuts',
                    'Protein bar'
                ),
                'calories' => 400
            ),
            array(
                'name' => 'Lunch',
                'time' => '1:00 PM',
                'foods' => array(
                    'Grilled chicken breast',
                    'Sweet potato',
                    'Broccoli',
                    'Brown rice'
                ),
                'calories' => 600
            ),
            array(
                'name' => 'Pre-workout',
                'time' => '4:00 PM',
                'foods' => array(
                    'Protein shake',
                    'Banana',
                    'Almonds'
                ),
                'calories' => 350
            ),
            array(
                'name' => 'Post-workout',
                'time' => '6:30 PM',
                'foods' => array(
                    'Protein shake',
                    'Rice cakes with peanut butter',
                    'Honey'
                ),
                'calories' => 450
            ),
            array(
                'name' => 'Dinner',
                'time' => '8:00 PM',
                'foods' => array(
                    'Steak or salmon',
                    'Quinoa',
                    'Mixed vegetables',
                    'Avocado'
                ),
                'calories' => 700
            )
        )
    ),
    'maintenance' => array(
        'name' => 'Maintenance Plan',
        'description' => 'A balanced meal plan to maintain your current weight and energy levels',
        'calories' => '2000-2200',
        'meals' => '4 meals/day',
        'meals_list' => array(
            array(
                'name' => 'Breakfast',
                'time' => '7:00 AM',
                'foods' => array(
                    'Whole grain toast with avocado',
                    'Scrambled eggs',
                    'Fresh fruit',
                    'Green tea'
                ),
                'calories' => 450
            ),
            array(
                'name' => 'Lunch',
                'time' => '12:30 PM',
                'foods' => array(
                    'Grilled chicken wrap',
                    'Mixed salad',
                    'Hummus',
                    'Whole grain pita'
                ),
                'calories' => 550
            ),
            array(
                'name' => 'Afternoon Snack',
                'time' => '4:00 PM',
                'foods' => array(
                    'Greek yogurt with berries',
                    'Handful of nuts',
                    'Dark chocolate'
                ),
                'calories' => 300
            ),
            array(
                'name' => 'Dinner',
                'time' => '7:00 PM',
                'foods' => array(
                    'Baked fish or chicken',
                    'Roasted vegetables',
                    'Quinoa or brown rice',
                    'Herbal tea'
                ),
                'calories' => 600
            )
        )
    )
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $meal_plans[$plan]['name']; ?> - Fitness Webro</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
        .main-content {
            margin-left: 250px;
            padding: 30px;
            transition: all 0.3s ease;
        }
        .meal-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: none;
            position: relative;
            overflow: hidden;
        }
        .meal-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .meal-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, #4b6cb7, #182848);
        }
        .plan-header {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(75, 108, 183, 0.2);
        }
        .meal-time {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 10px;
        }
        .food-item {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
            color: #2c3e50;
        }
        .food-item i {
            color: #4b6cb7;
            margin-right: 10px;
        }
        .calorie-badge {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(75, 108, 183, 0.2);
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .card-body {
            padding: 25px;
        }
        .card-title {
            color: #2c3e50;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .list-unstyled li {
            color: #6c757d;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }
        .list-unstyled li:hover {
            color: #4b6cb7;
            transform: translateX(5px);
        }
        .list-unstyled li i {
            color: #4b6cb7;
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
                padding: 20px;
            }
            .meal-card {
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Include Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Plan Header -->
        <div class="plan-header">
            <h2><?php echo $meal_plans[$plan]['name']; ?></h2>
            <p class="mb-0"><?php echo $meal_plans[$plan]['description']; ?></p>
            <div class="mt-3">
                <span class="badge bg-light text-dark me-2"><?php echo $meal_plans[$plan]['calories']; ?> calories</span>
                <span class="badge bg-light text-dark"><?php echo $meal_plans[$plan]['meals']; ?></span>
            </div>
        </div>

        <!-- Meals -->
        <div class="row">
            <?php foreach($meal_plans[$plan]['meals_list'] as $meal): ?>
            <div class="col-md-6">
                <div class="meal-card">
                    <h4><?php echo $meal['name']; ?></h4>
                    <div class="meal-time">
                        <i class="far fa-clock"></i> <?php echo $meal['time']; ?>
                    </div>
                    <div class="mt-3">
                        <?php foreach($meal['foods'] as $food): ?>
                        <div class="food-item">
                            <i class="fas fa-check-circle"></i>
                            <span><?php echo $food; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-3 text-end">
                        <span class="calorie-badge">
                            <?php echo $meal['calories']; ?> calories
                        </span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Nutrition Tips -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Nutrition Tips</h4>
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-info-circle text-primary me-2"></i>
                                Stay hydrated by drinking at least 8 glasses of water daily
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-info-circle text-primary me-2"></i>
                                Eat slowly and mindfully to better control portion sizes
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-info-circle text-primary me-2"></i>
                                Include a variety of colorful vegetables in your meals
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-info-circle text-primary me-2"></i>
                                Plan your meals ahead to avoid unhealthy food choices
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
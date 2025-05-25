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

// Get category from URL
$category = isset($_GET['category']) ? $_GET['category'] : '';

// Validate category
$valid_categories = array('strength', 'cardio', 'flexibility', 'hiit');
if(!in_array($category, $valid_categories)){
    header("location: workouts.php");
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

// Check if user has access to premium categories
if(!$current_subscription && $category !== 'strength'){
    header("location: workouts.php");
    exit;
}

// Get exercises based on category
$exercises = array(
    'strength' => array(
        array(
            'name' => 'Barbell Squats',
            'description' => 'Compound exercise targeting legs and core',
            'sets' => 4,
            'reps' => '8-10',
            'rest' => '90 seconds',
            'video' => 'https://www.youtube.com/embed/ultWZbUMPL8'
        ),
        array(
            'name' => 'Bench Press',
            'description' => 'Upper body compound movement for chest',
            'sets' => 4,
            'reps' => '8-10',
            'rest' => '90 seconds',
            'video' => 'https://www.youtube.com/embed/rT7DgCr-3pg'
        ),
        array(
            'name' => 'Deadlift',
            'description' => 'Full body compound exercise',
            'sets' => 4,
            'reps' => '6-8',
            'rest' => '120 seconds',
            'video' => 'https://www.youtube.com/embed/op9kVnSso6Q'
        ),
        array(
            'name' => 'Lat Pulldown',
            'description' => 'Back exercise using cable machine',
            'sets' => 3,
            'reps' => '10-12',
            'rest' => '60 seconds',
            'video' => 'https://www.youtube.com/embed/CAwf7n6Luuc'
        ),
        array(
            'name' => 'Leg Press',
            'description' => 'Machine exercise for lower body',
            'sets' => 4,
            'reps' => '10-12',
            'rest' => '90 seconds',
            'video' => 'https://www.youtube.com/embed/IZxyjW7MPJQ'
        )
    ),
    'cardio' => array(
        array(
            'name' => 'Treadmill HIIT',
            'description' => 'High-intensity interval training on treadmill - Alternate between 1 minute sprint and 1 minute walk',
            'sets' => 1,
            'reps' => '20 minutes',
            'rest' => 'N/A',
            'video' => 'https://www.youtube.com/embed/3WJ1pJ0jq1I'
        ),
        array(
            'name' => 'Stationary Bike Intervals',
            'description' => 'Cardio intervals on exercise bike - 30 seconds high intensity, 30 seconds recovery',
            'sets' => 1,
            'reps' => '20 minutes',
            'rest' => 'N/A',
            'video' => 'https://www.youtube.com/embed/7Lkz_4tQxU0'
        ),
        array(
            'name' => 'Rowing Machine',
            'description' => 'Full body cardio on rowing machine - Perfect for total body conditioning',
            'sets' => 1,
            'reps' => '15 minutes',
            'rest' => 'N/A',
            'video' => 'https://www.youtube.com/embed/8I1xVHsJvXY'
        ),
        array(
            'name' => 'Stair Master',
            'description' => 'Lower body cardio on stair machine - Great for building leg endurance',
            'sets' => 1,
            'reps' => '20 minutes',
            'rest' => 'N/A',
            'video' => 'https://www.youtube.com/embed/8iPzJfXmRwM'
        ),
        array(
            'name' => 'Elliptical Machine',
            'description' => 'Low-impact cardio on elliptical - Perfect for joint-friendly cardio',
            'sets' => 1,
            'reps' => '25 minutes',
            'rest' => 'N/A',
            'video' => 'https://www.youtube.com/embed/5kOKPsfCvX8'
        )
    ),
    'flexibility' => array(
        array(
            'name' => 'Cable Machine Stretches',
            'description' => 'Dynamic stretches using cable machine',
            'sets' => 3,
            'reps' => '10-12',
            'rest' => '30 seconds',
            'video' => 'https://www.youtube.com/embed/2tM1LFFxeKg'
        ),
        array(
            'name' => 'Foam Rolling',
            'description' => 'Self-myofascial release with foam roller',
            'sets' => 1,
            'reps' => '2 minutes per muscle',
            'rest' => 'N/A',
            'video' => 'https://www.youtube.com/embed/11RZsBz1K7U'
        ),
        array(
            'name' => 'Resistance Band Stretches',
            'description' => 'Flexibility work with resistance bands',
            'sets' => 3,
            'reps' => '30 seconds hold',
            'rest' => '30 seconds',
            'video' => 'https://www.youtube.com/embed/2tM1LFFxeKg'
        ),
        array(
            'name' => 'Smith Machine Stretches',
            'description' => 'Assisted stretches using Smith machine',
            'sets' => 3,
            'reps' => '30 seconds hold',
            'rest' => '30 seconds',
            'video' => 'https://www.youtube.com/embed/2tM1LFFxeKg'
        ),
        array(
            'name' => 'Cable Pull-throughs',
            'description' => 'Dynamic flexibility with cable machine',
            'sets' => 3,
            'reps' => '12-15',
            'rest' => '45 seconds',
            'video' => 'https://www.youtube.com/embed/2tM1LFFxeKg'
        )
    ),
    'hiit' => array(
        array(
            'name' => 'Battle Ropes',
            'description' => 'High-intensity battle rope exercises - Alternate waves and slams for maximum intensity',
            'sets' => 4,
            'reps' => '30 seconds',
            'rest' => '30 seconds',
            'video' => 'https://www.youtube.com/embed/0RfQzYjqQYw'
        ),
        array(
            'name' => 'Sled Push/Pull',
            'description' => 'High-intensity sled work - Push forward, pull backward for full body conditioning',
            'sets' => 4,
            'reps' => '20 meters',
            'rest' => '45 seconds',
            'video' => 'https://www.youtube.com/embed/7Lkz_4tQxU0'
        ),
        array(
            'name' => 'Assault Bike Intervals',
            'description' => 'HIIT on assault bike - Maximum effort intervals for calorie burn',
            'sets' => 6,
            'reps' => '30 seconds',
            'rest' => '30 seconds',
            'video' => 'https://www.youtube.com/embed/8I1xVHsJvXY'
        ),
        array(
            'name' => 'Rowing Machine Sprints',
            'description' => 'HIIT on rowing machine - Short, intense sprints with active recovery',
            'sets' => 8,
            'reps' => '20 seconds',
            'rest' => '40 seconds',
            'video' => 'https://www.youtube.com/embed/8iPzJfXmRwM'
        ),
        array(
            'name' => 'Weighted Sled Drags',
            'description' => 'High-intensity sled drag variations - Forward, backward, and lateral drags',
            'sets' => 4,
            'reps' => '30 seconds',
            'rest' => '45 seconds',
            'video' => 'https://www.youtube.com/embed/5kOKPsfCvX8'
        )
    )
);

// Get category details
$category_details = array(
    'strength' => array(
        'name' => 'Strength Training',
        'icon' => 'fas fa-dumbbell',
        'description' => 'Build muscle and increase strength with these fundamental exercises.'
    ),
    'cardio' => array(
        'name' => 'Cardio',
        'icon' => 'fas fa-heartbeat',
        'description' => 'Improve heart health and burn calories with these dynamic exercises.'
    ),
    'flexibility' => array(
        'name' => 'Flexibility',
        'icon' => 'fas fa-child',
        'description' => 'Enhance mobility and prevent injuries with these stretching exercises.'
    ),
    'hiit' => array(
        'name' => 'HIIT',
        'icon' => 'fas fa-bolt',
        'description' => 'High-intensity interval training for maximum calorie burn and fitness gains.'
    )
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $category_details[$category]['name']; ?> - Webro Fitness </title>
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
        .exercise-card {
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
        .exercise-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .exercise-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, #4b6cb7, #182848);
        }
        .exercise-video {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .exercise-video iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
        .category-header {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(75, 108, 183, 0.2);
        }
        .category-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .badge {
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: 500;
            margin-right: 10px;
        }
        .badge.bg-primary {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%) !important;
        }
        .badge.bg-secondary {
            background: #6c757d !important;
        }
        .btn-primary {
        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
            }
        }
        /* SweetAlert Custom Styles */
        .swal2-popup {
            font-family: 'Poppins', sans-serif;
            border-radius: 15px;
        }
        .swal2-title {
            font-weight: 600;
        }
        .swal2-confirm {
            background: linear-gradient(45deg, #ff4b2b, #ff416c) !important;
            border: none !important;
            box-shadow: 0 4px 15px rgba(255, 75, 43, 0.3) !important;
        }
        .swal2-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 75, 43, 0.4) !important;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Category Header -->
        <div class="category-header">
            <div class="category-icon">
                <i class="<?php echo $category_details[$category]['icon']; ?>"></i>
            </div>
            <h2><?php echo $category_details[$category]['name']; ?></h2>
            <p class="mb-0"><?php echo $category_details[$category]['description']; ?></p>
        </div>

        <!-- Exercises -->
        <div class="row">
            <?php foreach($exercises[$category] as $exercise): ?>
            <div class="col-md-6">
                <div class="exercise-card">
                    <div class="exercise-video">
                        <iframe src="<?php echo $exercise['video']; ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </div>
                    <h4><?php echo $exercise['name']; ?></h4>
                    <p class="text-muted"><?php echo $exercise['description']; ?></p>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div>
                            <span class="badge bg-primary me-2">
                                <?php echo isset($exercise['sets']) ? $exercise['sets'] . ' sets' : ''; ?>
                            </span>
                            <span class="badge bg-primary me-2">
                                <?php echo isset($exercise['reps']) ? $exercise['reps'] : ''; ?>
                            </span>
                            <span class="badge bg-secondary">
                                Rest: <?php echo $exercise['rest']; ?>
                            </span>
                        </div>
                        <button class="btn btn-primary" onclick="startExercise('<?php echo $exercise['name']; ?>')">
                            Start Exercise
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <script>
        function startExercise(exerciseName) {
            Swal.fire({
                title: 'Start Your Workout',
                html: `
                    <div class="mb-3">
                        <label class="form-label">Duration (minutes)</label>
                        <input type="number" id="duration" class="form-control" min="1" value="30">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Calories Burned</label>
                        <input type="number" id="calories" class="form-control" min="1" value="200">
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Start Workout',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#ff416c',
                cancelButtonColor: '#6c757d',
                showClass: {
                    popup: 'animate__animated animate__fadeInDown'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOutUp'
                },
                preConfirm: () => {
                    const duration = document.getElementById('duration').value;
                    const calories = document.getElementById('calories').value;
                    if (!duration || !calories) {
                        Swal.showValidationMessage('Please fill in all fields');
                        return false;
                    }
                    return { duration, calories };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading state
                    Swal.fire({
                        title: 'Processing...',
                        html: 'Saving your workout progress',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Send workout data to server
                    const formData = new FormData();
                    formData.append('activity_name', exerciseName);
                    formData.append('description', 'Completed ' + exerciseName + ' exercise');
                    formData.append('duration_minutes', result.value.duration);
                    formData.append('calories_burned', result.value.calories);

                    fetch('complete_workout.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire({
                                title: 'Great job! 🎉',
                                text: 'You\'ve completed your workout successfully!',
                                icon: 'success',
                                confirmButtonText: 'Awesome!',
                                confirmButtonColor: '#ff416c',
                                showClass: {
                                    popup: 'animate__animated animate__fadeInDown'
                                },
                                hideClass: {
                                    popup: 'animate__animated animate__fadeOutUp'
                                }
                            }).then(() => {
                                // Reload page to update stats
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                title: 'Oops! 😕',
                                text: data.message || 'Something went wrong',
                                icon: 'error',
                                confirmButtonText: 'Try Again',
                                confirmButtonColor: '#ff416c',
                                showClass: {
                                    popup: 'animate__animated animate__fadeInDown'
                                }
                            });
                        }
                    })
                    .catch(error => {
                        Swal.fire({
                            title: 'Error! 😕',
                            text: 'An error occurred while saving your workout',
                            icon: 'error',
                            confirmButtonText: 'Try Again',
                            confirmButtonColor: '#ff416c',
                            showClass: {
                                popup: 'animate__animated animate__fadeInDown'
                            }
                        });
                    });
                }
            });
        }
    </script>
</body>
</html> 
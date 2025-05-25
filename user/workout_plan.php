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
$valid_plans = array('beginner', 'intermediate', 'advanced');
if(!in_array($plan, $valid_plans)){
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

// Check if user has access to premium plans
if(!$current_subscription && $plan !== 'beginner'){
    header("location: workouts.php");
    exit;
}

// Get workout plans
$workout_plans = array(
    'beginner' => array(
        'name' => 'Beginner Plan',
        'description' => 'Perfect for those just starting their fitness journey',
        'duration' => '4 weeks',
        'level' => 'Beginner',
        'workouts' => array(
            array(
                'day' => 'Day 1',
                'focus' => 'Full Body',
                'exercises' => array(
                    array(
                        'name' => 'Machine Squats',
                        'sets' => 3,
                        'reps' => 12,
                        'rest' => '60 seconds',
                        'description' => 'A safe way to learn proper squat form using the Smith machine or squat rack.',
                        'video_url' => 'https://www.youtube.com/embed/1oed-UmAxFs'
                    ),
                    array(
                        'name' => 'Chest Press Machine',
                        'sets' => 3,
                        'reps' => 12,
                        'rest' => '60 seconds',
                        'description' => 'A beginner-friendly chest exercise using the chest press machine.',
                        'video_url' => 'https://www.youtube.com/embed/0G2_XV7slIg'
                    ),
                    array(
                        'name' => 'Seated Cable Row',
                        'sets' => 3,
                        'reps' => 12,
                        'rest' => '60 seconds',
                        'description' => 'A back exercise using the cable machine to build upper body strength.',
                        'video_url' => 'https://www.youtube.com/embed/G8l_8chR5BE'
                    )
                )
            ),
            array(
                'day' => 'Day 2',
                'focus' => 'Cardio',
                'exercises' => array(
                    array(
                        'name' => 'Treadmill Walking',
                        'duration' => '20 minutes',
                        'description' => 'Start with a comfortable pace on the treadmill to build endurance.',
                        'video_url' => 'https://www.youtube.com/embed/3WJ1pJ0jq1I'
                    ),
                    array(
                        'name' => 'Stationary Bike',
                        'duration' => '15 minutes',
                        'description' => 'Low-impact cardio exercise using the stationary bike.',
                        'video_url' => 'https://www.youtube.com/embed/3WJ1pJ0jq1I'
                    )
                )
            ),
            array(
                'day' => 'Day 3',
                'focus' => 'Upper Body',
                'exercises' => array(
                    array(
                        'name' => 'Lat Pulldown',
                        'sets' => 3,
                        'reps' => 12,
                        'rest' => '60 seconds',
                        'description' => 'A back exercise using the lat pulldown machine.',
                        'video_url' => 'https://www.youtube.com/embed/CAwf7n6Luuc'
                    ),
                    array(
                        'name' => 'Shoulder Press Machine',
                        'sets' => 3,
                        'reps' => 12,
                        'rest' => '60 seconds',
                        'description' => 'A shoulder exercise using the shoulder press machine.',
                        'video_url' => 'https://www.youtube.com/embed/3VcKaXpzqRo'
                    ),
                    array(
                        'name' => 'Tricep Pushdown',
                        'sets' => 3,
                        'reps' => 12,
                        'rest' => '60 seconds',
                        'description' => 'An arm exercise using the cable machine.',
                        'video_url' => 'https://www.youtube.com/embed/2-LAMcpzODU'
                    )
                )
            )
        )
    ),
    'intermediate' => array(
        'name' => 'Intermediate Plan',
        'description' => 'For those who want to take their fitness to the next level',
        'duration' => '6 weeks',
        'level' => 'Intermediate',
        'workouts' => array(
            array(
                'day' => 'Day 1',
                'focus' => 'Upper Body',
                'exercises' => array(
                    array(
                        'name' => 'Barbell Bench Press',
                        'sets' => 4,
                        'reps' => 10,
                        'rest' => '90 seconds',
                        'description' => 'A compound chest exercise using the barbell bench press.',
                        'video_url' => 'https://www.youtube.com/embed/rT7DgCr-3pg'
                    ),
                    array(
                        'name' => 'Incline Dumbbell Press',
                        'sets' => 3,
                        'reps' => 12,
                        'rest' => '90 seconds',
                        'description' => 'An upper chest exercise using dumbbells on an incline bench.',
                        'video_url' => 'https://www.youtube.com/embed/0G2_XV7slIg'
                    ),
                    array(
                        'name' => 'Cable Flyes',
                        'sets' => 3,
                        'reps' => 12,
                        'rest' => '60 seconds',
                        'description' => 'An isolation chest exercise using the cable machine.',
                        'video_url' => 'https://www.youtube.com/embed/Iwe6AmxVf7o'
                    )
                )
            ),
            array(
                'day' => 'Day 2',
                'focus' => 'Lower Body',
                'exercises' => array(
                    array(
                        'name' => 'Barbell Squats',
                        'sets' => 4,
                        'reps' => 10,
                        'rest' => '90 seconds',
                        'description' => 'A compound leg exercise using the barbell squat.',
                        'video_url' => 'https://www.youtube.com/embed/YaXPRqUwItQ'
                    ),
                    array(
                        'name' => 'Leg Press',
                        'sets' => 3,
                        'reps' => 12,
                        'rest' => '90 seconds',
                        'description' => 'A machine exercise for the lower body using the leg press.',
                        'video_url' => 'https://www.youtube.com/embed/IZxyjW7MPJQ'
                    ),
                    array(
                        'name' => 'Romanian Deadlift',
                        'sets' => 3,
                        'reps' => 12,
                        'rest' => '90 seconds',
                        'description' => 'A hamstring and lower back exercise using the barbell.',
                        'video_url' => 'https://www.youtube.com/embed/1Tq3QdYUuHs'
                    )
                )
            ),
            array(
                'day' => 'Day 3',
                'focus' => 'Back & Shoulders',
                'exercises' => array(
                    array(
                        'name' => 'Barbell Rows',
                        'sets' => 4,
                        'reps' => 10,
                        'rest' => '90 seconds',
                        'description' => 'A compound back exercise using the barbell.',
                        'video_url' => 'https://www.youtube.com/embed/G8l_8chR5BE'
                    ),
                    array(
                        'name' => 'Overhead Press',
                        'sets' => 3,
                        'reps' => 10,
                        'rest' => '90 seconds',
                        'description' => 'A shoulder exercise using the barbell.',
                        'video_url' => 'https://www.youtube.com/embed/3VcKaXpzqRo'
                    ),
                    array(
                        'name' => 'Face Pulls',
                        'sets' => 3,
                        'reps' => 15,
                        'rest' => '60 seconds',
                        'description' => 'A rear deltoid exercise using the cable machine.',
                        'video_url' => 'https://www.youtube.com/embed/rep-qVOkqgk'
                    )
                )
            )
        )
    ),
    'advanced' => array(
        'name' => 'Advanced Plan',
        'description' => 'Challenging workouts for experienced fitness enthusiasts',
        'duration' => '8 weeks',
        'level' => 'Advanced',
        'workouts' => array(
            array(
                'day' => 'Day 1',
                'focus' => 'Strength & Power',
                'exercises' => array(
                    array(
                        'name' => 'Deadlift',
                        'sets' => 4,
                        'reps' => 6,
                        'rest' => '120 seconds',
                        'description' => 'A compound full-body exercise using the barbell.',
                        'video_url' => 'https://www.youtube.com/embed/1Tq3QdYUuHs'
                    ),
                    array(
                        'name' => 'Power Clean',
                        'sets' => 4,
                        'reps' => 5,
                        'rest' => '120 seconds',
                        'description' => 'An explosive full-body exercise using the barbell.',
                        'video_url' => 'https://www.youtube.com/embed/1Tq3QdYUuHs'
                    ),
                    array(
                        'name' => 'Front Squat',
                        'sets' => 4,
                        'reps' => 6,
                        'rest' => '120 seconds',
                        'description' => 'An advanced squat variation using the barbell.',
                        'video_url' => 'https://www.youtube.com/embed/YaXPRqUwItQ'
                    )
                )
            ),
            array(
                'day' => 'Day 2',
                'focus' => 'Hypertrophy',
                'exercises' => array(
                    array(
                        'name' => 'Incline Bench Press',
                        'sets' => 4,
                        'reps' => 8,
                        'rest' => '90 seconds',
                        'description' => 'An upper chest exercise using the barbell.',
                        'video_url' => 'https://www.youtube.com/embed/rT7DgCr-3pg'
                    ),
                    array(
                        'name' => 'Pull-ups (Weighted)',
                        'sets' => 4,
                        'reps' => 8,
                        'rest' => '90 seconds',
                        'description' => 'An advanced back exercise using the pull-up bar with added weight.',
                        'video_url' => 'https://www.youtube.com/embed/CAwf7n6Luuc'
                    ),
                    array(
                        'name' => 'Dips (Weighted)',
                        'sets' => 4,
                        'reps' => 8,
                        'rest' => '90 seconds',
                        'description' => 'An advanced chest and tricep exercise using the dip bars with added weight.',
                        'video_url' => 'https://www.youtube.com/embed/2-LAMcpzODU'
                    )
                )
            ),
            array(
                'day' => 'Day 3',
                'focus' => 'Accessory Work',
                'exercises' => array(
                    array(
                        'name' => 'Lateral Raises',
                        'sets' => 4,
                        'reps' => 12,
                        'rest' => '60 seconds',
                        'description' => 'A shoulder isolation exercise using dumbbells.',
                        'video_url' => 'https://www.youtube.com/embed/3VcKaXpzqRo'
                    ),
                    array(
                        'name' => 'Bicep Curls',
                        'sets' => 4,
                        'reps' => 12,
                        'rest' => '60 seconds',
                        'description' => 'An arm exercise using dumbbells or barbell.',
                        'video_url' => 'https://www.youtube.com/embed/ykJmrZ5v0Oo'
                    ),
                    array(
                        'name' => 'Tricep Extensions',
                        'sets' => 4,
                        'reps' => 12,
                        'rest' => '60 seconds',
                        'description' => 'An arm exercise using the cable machine.',
                        'video_url' => 'https://www.youtube.com/embed/2-LAMcpzODU'
                    )
                )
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
    <title><?php echo $workout_plans[$plan]['name']; ?> - Webro Fitness </title>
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
        .workout-card {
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
        .workout-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .workout-card::before {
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
        .focus-badge {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(75, 108, 183, 0.2);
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
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(75, 108, 183, 0.3);
        }
        h3, h4 {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 15px;
        }
        p.text-muted {
            color: #6c757d !important;
            line-height: 1.6;
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
                padding: 20px;
            }
            .workout-card {
                margin-bottom: 15px;
            }
        }
        /* SweetAlert Custom Styles */
        .swal2-popup {
            font-family: 'Poppins', sans-serif;
            border-radius: 15px;
        }
        .swal2-title {
            font-weight: 600;
            color: #2c3e50;
        }
        .swal2-confirm {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%) !important;
            border: none !important;
            box-shadow: 0 4px 15px rgba(75, 108, 183, 0.3) !important;
        }
        .swal2-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(75, 108, 183, 0.4) !important;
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
            <h2><?php echo $workout_plans[$plan]['name']; ?></h2>
            <p class="mb-0"><?php echo $workout_plans[$plan]['description']; ?></p>
            <div class="mt-3">
                <span class="badge bg-light text-dark me-2"><?php echo $workout_plans[$plan]['duration']; ?></span>
                <span class="badge bg-light text-dark"><?php echo $workout_plans[$plan]['level']; ?></span>
            </div>
        </div>

        <!-- Workouts -->
        <?php foreach($workout_plans[$plan]['workouts'] as $workout): ?>
        <div class="workout-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="mb-0"><?php echo $workout['day']; ?></h3>
                <span class="focus-badge"><?php echo $workout['focus']; ?></span>
            </div>
            <div class="row">
                <?php foreach($workout['exercises'] as $exercise): ?>
                <div class="col-md-6 mb-4">
                    <div class="exercise-video">
                        <iframe src="<?php echo $exercise['video_url']; ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </div>
                    <h4><?php echo $exercise['name']; ?></h4>
                    <p class="text-muted"><?php echo $exercise['description']; ?></p>
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <?php if(isset($exercise['sets'])): ?>
                            <span class="badge bg-primary me-2"><?php echo $exercise['sets']; ?> sets</span>
                            <?php endif; ?>
                            <?php if(isset($exercise['reps'])): ?>
                            <span class="badge bg-primary me-2"><?php echo $exercise['reps']; ?> reps</span>
                            <?php endif; ?>
                            <?php if(isset($exercise['duration'])): ?>
                            <span class="badge bg-primary me-2"><?php echo $exercise['duration']; ?></span>
                            <?php endif; ?>
                            <?php if(isset($exercise['rest'])): ?>
                            <span class="badge bg-secondary">Rest: <?php echo $exercise['rest']; ?></span>
                            <?php endif; ?>
                        </div>
                        <button class="btn btn-primary" onclick="startExercise('<?php echo $exercise['name']; ?>')">
                            Start Exercise
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function startExercise(exerciseName) {
            Swal.fire({
                title: 'Start Exercise',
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
                confirmButtonText: 'Complete Exercise',
                cancelButtonText: 'Cancel',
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
                                title: 'Great job!',
                                text: 'Exercise completed successfully',
                                icon: 'success'
                            }).then(() => {
                                // Reload page to update stats
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message,
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        Swal.fire({
                            title: 'Error',
                            text: 'An error occurred while saving your workout',
                            icon: 'error'
                        });
                    });
                }
            });
        }
    </script>
</body>
</html> 
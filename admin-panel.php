<?php
session_start();
require_once 'db/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role_query = "SELECT role FROM users WHERE id = ?";
$role_stmt = mysqli_prepare($conn, $role_query);
mysqli_stmt_bind_param($role_stmt, 'i', $user_id);
mysqli_stmt_execute($role_stmt);
$role_result = mysqli_stmt_get_result($role_stmt);
$user_data = mysqli_fetch_assoc($role_result);
mysqli_stmt_close($role_stmt);

if (!$user_data || $user_data['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

$todayQuery = "SELECT COUNT(*) as count FROM bookings WHERE booking_date = ? AND status != 'canceled'";
$todayStmt = mysqli_prepare($conn, $todayQuery);
mysqli_stmt_bind_param($todayStmt, 's', $today);
mysqli_stmt_execute($todayStmt);
$todayResult = mysqli_stmt_get_result($todayStmt);
$todayCount = mysqli_fetch_assoc($todayResult)['count'] ?? 0;
mysqli_stmt_close($todayStmt);

$yesterdayQuery = "SELECT COUNT(*) as count FROM bookings WHERE booking_date = ? AND status != 'canceled'";
$yesterdayStmt = mysqli_prepare($conn, $yesterdayQuery);
mysqli_stmt_bind_param($yesterdayStmt, 's', $yesterday);
mysqli_stmt_execute($yesterdayStmt);
$yesterdayResult = mysqli_stmt_get_result($yesterdayStmt);
$yesterdayCount = mysqli_fetch_assoc($yesterdayResult)['count'] ?? 0;
mysqli_stmt_close($yesterdayStmt);

$todayDiff = $todayCount - $yesterdayCount;

$pendingQuery = "SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'";
$pendingResult = mysqli_query($conn, $pendingQuery);
$pendingCount = mysqli_fetch_assoc($pendingResult)['count'] ?? 0;

$firstDayOfMonth = date('Y-m-01');
$lastDayOfMonth = date('Y-m-t') . ' 23:59:59';
$firstDayOfLastMonth = date('Y-m-01', strtotime('-1 month'));
$lastDayOfLastMonth = date('Y-m-t', strtotime('-1 month')) . ' 23:59:59';

$newClientsQuery = "SELECT COUNT(*) as count FROM users WHERE reg_date >= ? AND reg_date <= ?";
$newClientsStmt = mysqli_prepare($conn, $newClientsQuery);
mysqli_stmt_bind_param($newClientsStmt, 'ss', $firstDayOfMonth, $lastDayOfMonth);
mysqli_stmt_execute($newClientsStmt);
$newClientsResult = mysqli_stmt_get_result($newClientsStmt);
$newClientsCount = mysqli_fetch_assoc($newClientsResult)['count'] ?? 0;
mysqli_stmt_close($newClientsStmt);

$lastMonthClientsQuery = "SELECT COUNT(*) as count FROM users WHERE reg_date >= ? AND reg_date <= ?";
$lastMonthClientsStmt = mysqli_prepare($conn, $lastMonthClientsQuery);
mysqli_stmt_bind_param($lastMonthClientsStmt, 'ss', $firstDayOfLastMonth, $lastDayOfLastMonth);
mysqli_stmt_execute($lastMonthClientsStmt);
$lastMonthClientsResult = mysqli_stmt_get_result($lastMonthClientsStmt);
$lastMonthClientsCount = mysqli_fetch_assoc($lastMonthClientsResult)['count'] ?? 0;
mysqli_stmt_close($lastMonthClientsStmt);

$clientsPercentChange = $lastMonthClientsCount > 0 
    ? round((($newClientsCount - $lastMonthClientsCount) / $lastMonthClientsCount) * 100, 1) 
    : ($newClientsCount > 0 ? 100 : 0);

$totalUsersQuery = "SELECT COUNT(*) as count FROM users";
$totalUsersResult = mysqli_query($conn, $totalUsersQuery);
$totalUsersCount = mysqli_fetch_assoc($totalUsersResult)['count'] ?? 0;

$dayNames = ['Ndz', 'Pon', 'Wt', 'Śr', 'Czw', 'Pt', 'Sob'];
$monthNames = ['Sty', 'Lut', 'Mar', 'Kwi', 'Maj', 'Cze', 'Lip', 'Sie', 'Wrz', 'Paź', 'Lis', 'Gru'];

$chart7Days = ['labels' => [], 'data' => [], 'prevData' => []];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $previousDate = date('Y-m-d', strtotime("-" . ($i + 7) . " days"));
    
    $dayOfWeek = date('w', strtotime($date));
    $chart7Days['labels'][] = $dayNames[$dayOfWeek];
    
    $dayQuery = "SELECT COUNT(*) as count FROM bookings WHERE booking_date = '$date' AND status != 'canceled'";
    $dayResult = mysqli_query($conn, $dayQuery);
    $chart7Days['data'][] = mysqli_fetch_assoc($dayResult)['count'] ?? 0;
    
    $prevDayQuery = "SELECT COUNT(*) as count FROM bookings WHERE booking_date = '$previousDate' AND status != 'canceled'";
    $prevDayResult = mysqli_query($conn, $prevDayQuery);
    $chart7Days['prevData'][] = mysqli_fetch_assoc($prevDayResult)['count'] ?? 0;
}

$chart30Days = ['labels' => [], 'data' => [], 'prevData' => []];
for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $previousDate = date('Y-m-d', strtotime("-" . ($i + 30) . " days"));
    
    $chart30Days['labels'][] = date('d.m', strtotime($date));
    
    $dayQuery = "SELECT COUNT(*) as count FROM bookings WHERE booking_date = '$date' AND status != 'canceled'";
    $dayResult = mysqli_query($conn, $dayQuery);
    $chart30Days['data'][] = mysqli_fetch_assoc($dayResult)['count'] ?? 0;
    
    $prevDayQuery = "SELECT COUNT(*) as count FROM bookings WHERE booking_date = '$previousDate' AND status != 'canceled'";
    $prevDayResult = mysqli_query($conn, $prevDayQuery);
    $chart30Days['prevData'][] = mysqli_fetch_assoc($prevDayResult)['count'] ?? 0;
}

$chartYear = ['labels' => [], 'data' => [], 'prevData' => []];
$currentYear = date('Y');
$previousYear = $currentYear - 1;

for ($m = 1; $m <= 12; $m++) {
    $chartYear['labels'][] = $monthNames[$m - 1];
    
    $monthQuery = "SELECT COUNT(*) as count FROM bookings WHERE YEAR(booking_date) = $currentYear AND MONTH(booking_date) = $m AND status != 'canceled'";
    $monthResult = mysqli_query($conn, $monthQuery);
    $chartYear['data'][] = mysqli_fetch_assoc($monthResult)['count'] ?? 0;
    
    $prevMonthQuery = "SELECT COUNT(*) as count FROM bookings WHERE YEAR(booking_date) = $previousYear AND MONTH(booking_date) = $m AND status != 'canceled'";
    $prevMonthResult = mysqli_query($conn, $prevMonthQuery);
    $chartYear['prevData'][] = mysqli_fetch_assoc($prevMonthResult)['count'] ?? 0;
}

$chartLabels = $chart7Days['labels'];
$chartData = $chart7Days['data'];
$previousWeekData = $chart7Days['prevData'];

$recentBookingsQuery = "SELECT b.*, u.name as user_name, u.surname as user_surname 
                        FROM bookings b 
                        LEFT JOIN users u ON b.user_id = u.id 
                        ORDER BY b.created_at DESC 
                        LIMIT 5";
$recentBookingsResult = mysqli_query($conn, $recentBookingsQuery);
$recentBookings = [];
if ($recentBookingsResult) {
    while ($row = mysqli_fetch_assoc($recentBookingsResult)) {
        $recentBookings[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel admina</title>
    
    <link rel="stylesheet" href="./css/admin-panel.css">

    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Stencil:opsz,wght@10..72,100..900&family=Big+Shoulders:opsz,wght@10..72,100..900&family=Outfit:wght@100..900&family=Roboto+Mono:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">


    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="admin-wrapper">

   <?php 
   $pending_bookings_count = $pendingCount;
   include 'components/sidebar.php'; 
   ?>

    <main class="main-content">
        
        <?php include 'components/top-bar.php' ?>

        <div class="content-container">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="icon-box red">
                        <i class="ph ph-calendar"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Dzisiejsze wizyty</h3>
                        <p class="number"><?php echo $todayCount; ?></p>
                        <span class="trend <?php echo $todayDiff >= 0 ? 'up' : 'down'; ?>">
                            <?php echo ($todayDiff >= 0 ? '+' : '') . $todayDiff; ?> od wczoraj
                        </span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="icon-box blue">
                        <i class="ph ph-clock-countdown"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Oczekujące</h3>
                        <p class="number"><?php echo $pendingCount; ?></p>
                        <span class="trend neutral">Wymagają akcji</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="icon-box green">
                        <i class="ph ph-users-three"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Nowi Klienci (msc)</h3>
                        <p class="number"><?php echo $newClientsCount; ?></p>
                        <span class="trend <?php echo $clientsPercentChange >= 0 ? 'up' : 'down'; ?>">
                            <?php echo ($clientsPercentChange >= 0 ? '+' : '') . $clientsPercentChange; ?>% vs poprz. msc
                        </span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="icon-box orange">
                        <i class="ph ph-user-list"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Wszyscy klienci</h3>
                        <p class="number"><?php echo $totalUsersCount; ?></p>
                        <span class="trend neutral">Zarejestrowanych</span>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                
                <div class="chart-section card">
                    <div class="card-header">
                        <h2>Przegląd Rezerwacji</h2>
                        <select class="manthey-select" id="chart-period-select">
                            <option value="7days">Ostatnie 7 dni</option>
                            <option value="30days">Ostatnie 30 dni</option>
                            <option value="year">Ten rok</option>
                        </select>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <div class="recent-bookings card">
                    <div class="card-header">
                        <h2>Najnowsze zgłoszenia</h2>
                        <a href="admin-bookings.php" class="view-all">Zobacz wszystkie</a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="simple-table">
                            <thead>
                                <tr>
                                    <th>Klient</th>
                                    <th>Samochód</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentBookings)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center; color: #888; padding: 30px;">
                                            Brak rezerwacji
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentBookings as $booking): 
                                        $bookingDate = new DateTime($booking['booking_date']);
                                        $bookingTime = date('H:i', strtotime($booking['booking_time']));
                                        $todayDate = new DateTime('today');
                                        $tomorrowDate = new DateTime('tomorrow');
                                        
                                        if ($bookingDate->format('Y-m-d') === $todayDate->format('Y-m-d')) {
                                            $dateLabel = $bookingTime . ' Dzisiaj';
                                        } elseif ($bookingDate->format('Y-m-d') === $tomorrowDate->format('Y-m-d')) {
                                            $dateLabel = $bookingTime . ' Jutro';
                                        } else {
                                            $dateLabel = $bookingTime . ' ' . $bookingDate->format('d.m');
                                        }
                                        
                                        $statusClass = $booking['status'] ?? 'pending';
                                        $statusLabels = [
                                            'pending' => 'Oczekuje',
                                            'confirmed' => 'Zatwierdzona',
                                            'completed' => 'Zakończona',
                                            'canceled' => 'Anulowana'
                                        ];
                                        $statusLabel = $statusLabels[$statusClass] ?? 'Nieznany';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="client-cell">
                                                <strong><?php echo htmlspecialchars(($booking['user_name'] ?? '') . ' ' . ($booking['user_surname'] ?? '')); ?></strong>
                                                <small><?php echo $dateLabel; ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($booking['car_make'] . ' ' . $booking['car_model']); ?></td>
                                        <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div> </div>
    </main>
</div>

<script>
    const chartDataSets = {
        '7days': {
            labels: <?php echo json_encode($chart7Days['labels']); ?>,
            data: <?php echo json_encode($chart7Days['data']); ?>,
            prevData: <?php echo json_encode($chart7Days['prevData']); ?>,
            prevLabel: 'Poprzedni tydzień'
        },
        '30days': {
            labels: <?php echo json_encode($chart30Days['labels']); ?>,
            data: <?php echo json_encode($chart30Days['data']); ?>,
            prevData: <?php echo json_encode($chart30Days['prevData']); ?>,
            prevLabel: 'Poprzednie 30 dni'
        },
        'year': {
            labels: <?php echo json_encode($chartYear['labels']); ?>,
            data: <?php echo json_encode($chartYear['data']); ?>,
            prevData: <?php echo json_encode($chartYear['prevData']); ?>,
            prevLabel: 'Poprzedni rok'
        }
    };
</script>
<script src="js/admin-sidebar.js"></script>
<script src="js/admin-panel.js"></script>

</body>
</html>
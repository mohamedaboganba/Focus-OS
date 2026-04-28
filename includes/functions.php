<?php
function addXP($user_id, $xp, $conn) {
    mysqli_query($conn, "UPDATE users SET total_xp = total_xp + $xp WHERE id = $user_id");
}

function updateStreak($user_id, $conn) {
    mysqli_query($conn, "UPDATE users SET streak = streak + 1 WHERE id = $user_id");
}

function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if($diff < 60) return $diff . ' seconds ago';
    if($diff < 3600) return floor($diff/60) . ' minutes ago';
    if($diff < 86400) return floor($diff/3600) . ' hours ago';
    if($diff < 604800) return floor($diff/86400) . ' days ago';
    return date('M d', $time);
}
?>
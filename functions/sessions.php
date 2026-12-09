<?php

//Start user session
function startUserSession($pdo){
    if(!isset($_SESSION['user_id'])){
        return false;
    }
     $user_id = $_SESSION['user_id'];

    $stmt = $pdo->prepare("
        INSERT INTO user_sessions(
            user_id,
            session_start
        ) VALUES (
            :user_id,
            NOW()
        )
    
    ");

    $stmt->execute([
        ':user_id' => $user_id
    ]);

    return $pdo->lastInsertId();
}


// End user session
function endUserSession($pdo){
    
    if(!isset($_SESSION['session_id'])){
        return false;
    }
    
    $session_id = $_SESSION['session_id'];

    $stmt = $pdo->prepare("
        UPDATE user_sessions
        SET 
            session_end = NOW(),
            session_duration = TIMESTAMPDIFF(
                SECOND, 
                session_start, 
                NOW()
            )
        WHERE session_id = :session_id
    ");

    return $stmt->execute([
        'session_id' => $session_id
    ]);
}

    // Function check user for active session
    function hasActiveUserSession($pdo, $user_id){
        $stmt = $pdo->prepare("
            SELECT session_id
            FROM user_sessions
            WHERE user_id = :user_id
            AND session_end IS NULL
            LIMIT 1
        ");

        $stmt->execute([
            'user_id' => $user_id
        ]);

        return(bool) $stmt->fetchColumn();
}

// Session Timeout
function checkSessionTimeout (){
global $pdo;

    // Timeout Settings
    // 10 secs for testing
    // 1800 secs for 30 mins session time

    $timeout = 60;

    // Check last activity
    if(isset($_SESSION['last_activity'])){

        $inactive = time() - $_SESSION['last_activity'];

        if($inactive >= $timeout){
        // End database session
        endUserSession($pdo);

        // Destroy PHP Session
        session_unset();
        session_destroy();

        // Redirect
        header(
            'Location: '. 
            BASE_URL . 
            '/index.php?timeout=1'
        );

        exit;

        }
    }

    $_SESSION['last_activity'] = time();

}

?>
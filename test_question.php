<?php
session_start();

$is_guest = isset($_SESSION['guest']) && !isset($_SESSION['user_id']);

if (!isset($_SESSION['user_id']) && !$is_guest) {
    header("Location: index.php");
    exit;
}

include 'MMheader.php';
require_once __DIR__ . '/db.php';

$type = $_GET['type'] ?? "quick";

//Guest path 
if ($is_guest) {

    $session_key = 'guest_att_id_' . $type;

    if (!empty($_SESSION[$session_key])) {
        $attempt_id = (int)$_SESSION[$session_key];

        $stmt = $pdo->prepare(
            "SELECT guest_att_id FROM guest_attempt
             WHERE guest_att_id = ? AND completed_indicator = 0"
        );
        $stmt->execute([$attempt_id]);
        if (!$stmt->fetch()) {
            unset($_SESSION[$session_key]);
            $attempt_id = null;
        }
    } else {
        $attempt_id = null;
    }

    if (!$attempt_id) {
        $pdo->prepare(
            "INSERT INTO guest_attempt (attempt_time, completed_indicator, test_type, expiry_time)
             VALUES (NOW(), 0, ?, DATE_ADD(NOW(), INTERVAL 3 DAY))"
        )->execute([$type]);
        $attempt_id = (int)$pdo->lastInsertId();
        $_SESSION[$session_key] = $attempt_id;
    }

    $saved_ans = [];
    $stmt = $pdo->prepare("SELECT quiz_question, quiz_answer FROM guest_answer WHERE guest_att_id = ?");
    $stmt->execute([$attempt_id]);
    foreach ($stmt->fetchAll() as $row) {
        $q = $row['quiz_question'];
        $saved_ans[$q][] = $row['quiz_answer'];
    }

// Loggedin user 
} else {
    $user_id = (int)$_SESSION['user_id'];

    $stmt = $pdo->prepare(
        "SELECT attempt_id FROM quiz_attempt
         WHERE user_id = ? AND test_type = ? AND completed_indicator = 0
         LIMIT 1"
    );
    $stmt->execute([$user_id, $type]);
    $existing = $stmt->fetch();

    if ($existing) {
        $attempt_id = (int)$existing['attempt_id'];
        $pdo->prepare("UPDATE quiz_attempt SET attempt_time = NOW() WHERE attempt_id = ?")
            ->execute([$attempt_id]);
    } else {
        $pdo->prepare(
            "INSERT INTO quiz_attempt (user_id, attempt_time, completed_indicator, test_type) VALUES (?, NOW(), 0, ?)"
        )->execute([$user_id, $type]);
        $attempt_id = (int)$pdo->lastInsertId();
    }

    $saved_ans = [];
    $stmt = $pdo->prepare("SELECT quiz_question, quiz_answer FROM quiz_answer WHERE attempt_id = ?");
    $stmt->execute([$attempt_id]);
    foreach ($stmt->fetchAll() as $row) {
        $q = $row['quiz_question'];
        $saved_ans[$q][] = $row['quiz_answer'];
    }
}

$quick_qna = [
    "industry" => [
        1 => [
            "question" => "Primary Industry Interest",
            "type" => "industry",
            "options" => [
                "Technology & Digital",
                "Healthcare & Science",
                "Creative Arts & Design",
                "Business, Finance & Law",
                "Energy, Oil & Gas",
                "Manufacturing & Industrial",
                "Real Estate & Construction",
                "Retail & E-commerce",
                "Agriculture & Food Production",
                "Transportation & Logistics",
                "Education & Knowledge Economy",
                "Hospitality, Tourism & Leisure",
                "Utilities & Environmental Services",
                "Media, Information & Telecommunications",
                "Chemicals & Mining"
            ]
        ]
    ],

    "mbti" => [
            2 => ["question" => "I prefer to process my thoughts out loud rather than reflecting on them privately.", "type" => "likert"],
            3 => ["question" => "After a long day of social interaction, I feel energized rather than drained.", "type" => "likert"],
            4 => ["question" => "I am usually the one to initiate conversations in a group setting.", "type" => "likert"],
            5 => ["question" => "I find it easy to 'think on my feet' during meetings without prior preparation.", "type" => "likert"],
            6 => ["question" => "I prefer working in a bustling environment over a quiet, secluded space.", "type" => "likert"],
            7 => ["question" => "I prefer dealing with concrete facts and data rather than abstract theories.", "type" => "likert"],
            8 => ["question" => "I focus more on the reality of 'how things are' than the possibility of 'how they could be.'", "type" => "likert"],
            9 => ["question" => "I am more comfortable following established, proven methods than inventing new ones.", "type" => "likert"],
            10 => ["question" => "I tend to notice specific details and immediate surroundings very quickly.", "type" => "likert"],
            11 => ["question" => "I value practical experience more than creative inspiration.", "type" => "likert"],
            12 => ["question" => "I prioritize logic and objective truth over maintaining harmony in a group.", "type" => "likert"],
            13 => ["question" => "In a disagreement, I focus on being fair and right rather than being kind.", "type" => "likert"],
            14 => ["question" => "I make decisions based on cold analysis rather than my personal values or the feelings of others.", "type" => "likert"],
            15 => ["question" => "I am comfortable giving and receiving direct, blunt feedback.", "type" => "likert"],
            16 => ["question" => "I believe that 'getting the job done' is more important than 'how the team feels.'", "type" => "likert"],
            17 => ["question" => "I feel better when I have a detailed plan rather than 'going with the flow.'", "type" => "likert"],
            18 => ["question" => "I prefer to finish tasks well before the deadline to avoid last-minute stress.", "type" => "likert"],
            19 => ["question" => "I dislike it when plans change at the last minute.", "type" => "likert"],
            20 => ["question" => "My workspace and digital files are usually highly organized and structured", "type" => "likert"],
            21 => ["question" => "I find it difficult to start work without a clear set of instructions or a 'to-do' list.", "type" => "likert"] 
    ],

    "career" => [
            22 => ["question" => "Promotion.", "type" => "likert"],
            23 => ["question" => "Being able to show that I have more to offer than my colleagues.", "type" => "likert"],
            24 => ["question" => "To be able to see that I am doing better than those I am in competition with.", "type" => "likert"],
            25 => ["question" => "Control over how and when I work.", "type" => "likert"],
            26 => ["question" => "Being able to work when and where I want so long as I can deliver results.", "type" => "likert"],
            27 => ["question" => "Being able to make decisions without being controlled by organisational bureaucracy.", "type" => "likert"],
            28 => ["question" => "Being able to get a job done well through managing the efforts of others.", "type" => "likert"],
            29 => ["question" => "Leading a team on key organisational projects.", "type" => "likert"],
            30 => ["question" => "Being able to get the most out of people in order to achieve the set goal.", "type" => "likert"],
            31 => ["question" => "Enough leisure time to travel, relax and be myself.", "type" => "likert"],
            32 => ["question" => "A balance between work and other areas of my life.", "type" => "likert"],
            33 => ["question" => "Being able to put work in its place as an important, but not the only part of my life.", "type" => "likert"],
            34 => ["question" => "Being part of an Organisation", "type" => "likert"],
            35 => ["question" => "Being able to identify closely with an organisation.", "type" => "likert"],
            36 => ["question" => "To have the status that comes with being part of a successful company.", "type" => "likert"],
            37 => ["question" => "To be recognised for my expertise.", "type" => "likert"],
            38 => ["question" => "Knowing that I am respected for the specialist skills that I bring.", "type" => "likert"],
            39 => ["question" => "Knowing every year that I have further developed my expertise.", "type" => "likert"],
            40 => ["question" => "Being able to contribute new ideas which will help build the future.", "type" => "likert"],
            41 => ["question" => "Being given challenges which stretch me intellectually.", "type" => "likert"],
            42 => ["question" => "To be involved in assignments which will take the organisation forward.", "type" => "likert"],
            43 => ["question" => "Opening up new business directions through initiating new ideas.", "type" => "likert"],
            44 => ["question" => "Taking the risk of getting a new business venture off the ground.", "type" => "likert"],
            45 => ["question" => "The excitement of creating something new whose success depends on me.", "type" => "likert"]
    ]
];

$advanced_qna = [
    "industry" => [
        1 => [
            "question" => "Primary Industry Interest",
            "type" => "industry",
            "options" => [
                "Technology & Digital",
                "Healthcare & Science",
                "Creative Arts & Design",
                "Business, Finance & Law",
                "Energy, Oil & Gas",
                "Manufacturing & Industrial",
                "Real Estate & Construction",
                "Retail & E-commerce",
                "Agriculture & Food Production",
                "Transportation & Logistics",
                "Education & Knowledge Economy",
                "Hospitality, Tourism & Leisure",
                "Utilities & Environmental Services",
                "Media, Information & Telecommunications",
                "Chemicals & Mining"
            ]
        ]
    ],

    "mbti" => [
        2 => ["question" => "At a party do you:", "type" => "binary", "options" => [
            "Interact with many, including strangers",
            "Interact with a few, known to you"
        ]],
        3 => ["question" => "Are you more:", "type" => "binary", "options" => [
            "Realistic than speculative",
            "Speculative than realistic"
        ]],
        4 => ["question" => "Is it worse to:", "type" => "binary", "options" => [
            "Have your “head in the clouds”",
            "Be “in a rut”"
        ]],
        5 => ["question" => "Are you more impressed by:", "type" => "binary", "options" => [
            "Principles",
            "Emotions"
        ]],
        6 => ["question" => "Are more drawn toward the:", "type" => "binary", "options" => [
            "Convincing",
            "Touching"
        ]],
        7 => ["question" => "Do you prefer to work:", "type" => "binary", "options" => [
            "To deadlines",
            "Just “whenever”"
        ]],
        8 => ["question" => "Do you tend to choose:", "type" => "binary", "options" => [
            "Rather carefully",
            "Somewhat impulsively"
        ]],
        9 => ["question" => "At parties do you:", "type" => "binary", "options" => [
            "Stay late, with increasing energy",
            "Leave early with decreased energy"
        ]],
        10 => ["question" => "Are you more attracted to:", "type" => "binary", "options" => [
            "Sensible people",
            "Imaginative people"
        ]],
        11 => ["question" => "Are you more interested in:", "type" => "binary", "options" => [
            "What is actual",
            "What is possible"
        ]],
        12 => ["question" => "In judging others are you more swayed by:", "type" => "binary", "options" => [
            "Laws than circumstances",
            "Circumstances than laws"
        ]],
        13 => ["question" => "In approaching others is your inclination to be somewhat:", "type" => "binary", "options" => [
            "Objective",
            "Personal"
        ]],
        14 => ["question" => "Are you more:", "type" => "binary", "options" => [
            "Punctual",
            "Leisurely"
        ]],
        15 => ["question" => "Does it bother you more having things:", "type" => "binary", "options" => [
            "Incomplete",
            "Completed"
        ]],
        16 => ["question" => "In your social groups do you:", "type" => "binary", "options" => [
            "Keep abreast of other's happenings",
            "Get behind on the news"
        ]],
        17 => ["question" => "In doing ordinary things are you more likely to:", "type" => "binary", "options" => [
            "Do it the usual way",
            "Do it your own way"
        ]],
        18 => ["question" => "Writers should:", "type" => "binary", "options" => [
            "“Say what they mean and mean what they say”",
            "Express things more by use of analogy"
        ]],
        19 => ["question" => "Which appeals to you more:", "type" => "binary", "options" => [
            "Consistency of thought",
            "Harmonious human relationships"
        ]],
        20 => ["question" => "Are you more comfortable in making:", "type" => "binary", "options" => [
            "Logical judgments",
            "Value judgments"
        ]],
        21 => ["question" => "Do you want things:", "type" => "binary", "options" => [
            "Settled and decided",
            "Unsettled and undecided"
        ]],
        22 => ["question" => "Would you say you are more:", "type" => "binary", "options" => [
            "Serious and determined",
            "Easy-going"
        ]],
        23 => ["question" => "In phoning do you:", "type" => "binary", "options" => [
            "Rarely question that it will all be said",
            "Rehearse what you'll say"
        ]],
        24 => ["question" => "Facts:", "type" => "binary", "options" => [
            "“Speak for themselves”",
            "Illustrate principles"
        ]],
        25 => ["question" => "Are visionaries:", "type" => "binary", "options" => [
            "somewhat annoying",
            "rather fascinating"
        ]],
        26 => ["question" => "Are you more often:", "type" => "binary", "options" => [
            "a cool-headed person",
            "a warm-hearted person"
        ]],
        27 => ["question" => "Is it worse to be:", "type" => "binary", "options" => [
            "unjust",
            "merciless"
        ]],
        28 => ["question" => "Should one usually let events occur:", "type" => "binary", "options" => [
            "by careful selection and choice",
            "randomly and by chance"
        ]],
        29 => ["question" => "Do you feel better about:", "type" => "binary", "options" => [
          "having purchased",
            "having the option to buy"
        ]],
        30 => ["question" => "In company do you:", "type" => "binary", "options" => [
            "initiate conversation",
            "wait to be approached"
        ]],
        31 => ["question" => "Common sense is:", "type" => "binary", "options" => [
            "rarely questionable",
            "frequently questionable"
        ]],
        32 => ["question" => "Children often do not:", "type" => "binary", "options" => [
            "make themselves useful enough",
            "exercise their fantasy enough"
        ]],
        33 => ["question" => "In making decisions do you feel more comfortable with:", "type" => "binary", "options" => [
            "standards",
            "feelings"
        ]],
        34 => ["question" => "Are you more:", "type" => "binary", "options" => [
            "firm than gentle",
            "gentle than firm"
        ]],
        35 => ["question" => "Which is more admirable:", "type" => "binary", "options" => [
            "the ability to organize and be methodical",
            "the ability to adapt and make do"
        ]],
        36 => ["question" => "Do you put more value on:", "type" => "binary", "options" => [
            "infinite",
            "open-minded"
        ]],
        37 => ["question" => "Does new and non-routine interaction with others:", "type" => "binary", "options" => [
            "stimulate and energize you",
            "tax your reserves"
        ]],
        38 => ["question" => "Are you more frequently:", "type" => "binary", "options" => [
            "a practical sort of person",
            "a fanciful sort of person"
        ]],
        39 => ["question" => "Are you more likely to:", "type" => "binary", "options" => [
            "see how others are useful",
            "see how others see"
        ]],
        40 => ["question" => "Which is more satisfying:", "type" => "binary", "options" => [
            "to discuss an issue thoroughly",
            "to arrive at agreement on an issue"
        ]],
        41 => ["question" => "Which rules you more:", "type" => "binary", "options" => [
            "your head",
            "your heart"
        ]],
        42 => ["question" => "Are you more comfortable with work that is:", "type" => "binary", "options" => [
            "contracted",
            "done on a casual basis"
        ]],
        43 => ["question" => "Do you tend to look for:", "type" => "binary", "options" => [
            "the orderly",
            "Speculative than realistic"
        ]],
        44 => ["question" => "Do you prefer:", "type" => "binary", "options" => [
            "many friends with brief contact",
            "a few friends with more lengthy contact"
        ]],
        45 => ["question" => "Do you go more by:", "type" => "binary", "options" => [
            "facts",
            "principles"
        ]],
        46 => ["question" => "Are you more interested in:", "type" => "binary", "options" => [
            "production and distribution",
            "design and research"
        ]],
        47 => ["question" => "Which is more of a compliment:", "type" => "binary", "options" => [
            "“There is a very logical person.”",
            "“There is a very sentimental person.”"
        ]],
        48 => ["question" => "Do you value in yourself more that you are:", "type" => "binary", "options" => [
            "unwavering",
            "devoted"
        ]],
        49 => ["question" => "Do you more often prefer the", "type" => "binary", "options" => [
            "final and unalterable statement",
            "tentative and preliminary statement"
        ]],
        50 => ["question" => "Are you more comfortable:", "type" => "binary", "options" => [
            "after a decision",
            "before a decision"
        ]],
        51 => ["question" => "Do you:", "type" => "binary", "options" => [
            "speak easily and at length with strangers",
            "find little to say to strangers"
        ]],
        52 => ["question" => "Are you more likely to trust your:", "type" => "binary", "options" => [
            "experience",
            "hunch"
        ]],
        53 => ["question" => "Do you feel:", "type" => "binary", "options" => [
            "more practical than ingenious",
            "more ingenious than practical"
        ]],
        54 => ["question" => "Which person is more to be complimented one of:", "type" => "binary", "options" => [
            "clear reason",
            "strong feeling"
        ]],
        55 => ["question" => "Are you inclined more to be:", "type" => "binary", "options" => [
            "fair-minded",
            "sympathetic"
        ]],
        56 => ["question" => "Is it preferable mostly to:", "type" => "binary", "options" => [
            "make sure things are arranged",
            "just let things happen"
        ]],
        57 => ["question" => "In relationships should most things be:", "type" => "binary", "options" => [
            "re-negotiable",
            "random and circumstantial"
        ]],
        58 => ["question" => "When the phone rings do you:", "type" => "binary", "options" => [
            "hasten to get to it first",
            "hope someone else will answer"
        ]],
        59 => ["question" => "Do you prize more in yourself:", "type" => "binary", "options" => [
            "a strong sense of reality",
            "a vivid imagination"
        ]],
        60 => ["question" => "Are you drawn more to:", "type" => "binary", "options" => [
            "fundamentals",
            "overtones"
        ]],
        61 => ["question" => "Which seems the greater error:", "type" => "binary", "options" => [
            "to be too passionate",
            "to be too objective"
        ]],
        62 => ["question" => "Do you see yourself as basically:", "type" => "binary", "options" => [
            "hard-headed",
            "soft-hearted"
        ]],
        63 => ["question" => "Which situation appeals to you more:", "type" => "binary", "options" => [
            "the structured and scheduled",
            "the unstructured and unscheduled"
        ]],
        64 => ["question" => "Are you a person that is more:", "type" => "binary", "options" => [
            "routinized than whimsical",
            "whimsical than routinized"
        ]],
        65 => ["question" => "In writings do you prefer:", "type" => "binary", "options" => [
            "the more literal",
            "the more figurative"
        ]],
        66 => ["question" => "Which do you wish more for yourself:", "type" => "binary", "options" => [
            "clarity of reason",
            "strength of compassion"
        ]],
        67 => ["question" => "Do you prefer the:", "type" => "binary", "options" => [
            "planned event",
            "unplanned event"
        ]]
    ],
    
    "career" => [
            68 => ["question" => "Promotion.", "type" => "likert"],
            69 => ["question" => "Being able to show that I have more to offer than my colleagues.", "type" => "likert"],
            70 => ["question" => "To be able to see that I am doing better than those I am in competition with.", "type" => "likert"],
            71 => ["question" => "Control over how and when I work.", "type" => "likert"],
            72 => ["question" => "Being able to work when and where I want so long as I can deliver results.", "type" => "likert"],
            73 => ["question" => "Being able to make decisions without being controlled by organisational bureaucracy.", "type" => "likert"],
            74 => ["question" => "Being able to get a job done well through managing the efforts of others.", "type" => "likert"],
            75 => ["question" => "Leading a team on key organisational projects.", "type" => "likert"],
            76 => ["question" => "Being able to get the most out of people in order to achieve the set goal.", "type" => "likert"],
            77 => ["question" => "Enough leisure time to travel, relax and be myself.", "type" => "likert"],
            78 => ["question" => "A balance between work and other areas of my life.", "type" => "likert"],
            79 => ["question" => "Being able to put work in its place as an important, but not the only part of my life.", "type" => "likert"],
            80 => ["question" => "Being part of an Organisation", "type" => "likert"],
            81 => ["question" => "Being able to identify closely with an organisation.", "type" => "likert"],
            82 => ["question" => "To have the status that comes with being part of a successful company.", "type" => "likert"],
            83 => ["question" => "To be recognised for my expertise.", "type" => "likert"],
            84 => ["question" => "Knowing that I am respected for the specialist skills that I bring.", "type" => "likert"],
            85 => ["question" => "Knowing every year that I have further developed my expertise.", "type" => "likert"],
            86 => ["question" => "Being able to contribute new ideas which will help build the future.", "type" => "likert"],
            87 => ["question" => "Being given challenges which stretch me intellectually.", "type" => "likert"],
            88 => ["question" => "To be involved in assignments which will take the organisation forward.", "type" => "likert"],
            89 => ["question" => "Opening up new business directions through initiating new ideas.", "type" => "likert"],
            90 => ["question" => "Taking the risk of getting a new business venture off the ground.", "type" => "likert"],
            91 => ["question" => "The excitement of creating something new whose success depends on me.", "type" => "likert"]
    ]
];

$questions = ($type == "quick")
? $quick_qna
: $advanced_qna;

?>
    

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Question</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />

<style>
    *{
        margin:0;
        padding:0;
        box-sizing:border-box;
    }

    body{
        background-color:#C9AD93;
        margin:0;
        padding: 0;
        color: #000000;
    }

    .page-content{
        padding:40px 60px;
    }

    .top-header{
        margin-bottom:30px;
    }

    .page-title{
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:20px;
        margin-bottom:15px;
    }

    .page-title h1{
        margin: 0;
        font-size: 22px;
    }

    .page-title p{
        font-size: 16px;
        color: #6b6262;
        margin-top: 8px;
    }

    .desktop-actions{
        display:flex;
        gap:12px;
        flex-shrink:0;
    }

   .sticky-controls{
        position: sticky;
        top: 50px; 
        z-index: 999;
        background: #C9AD93;
        padding: 12px 0;
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
    }

    .sticky-controls .desktop-scroll-actions{
        display:none;
        gap:12px;
    }

    .mobile-actions{
        display:none;
    }

    .progress-wrapper{
        padding:14px 18px;
        border-radius:16px;
        width: 100%;
        box-shadow:0 4px 10px rgba(0,0,0,0.06);
    }

    .progress-info{
        display:flex;
        justify-content:space-between;
        margin-bottom:12px;
        font-size:14px;
        font-weight:600;
    }

    .progress-bar{
        width:100%;
        height:14px;
        background:#E5E7EB;
        border-radius:20px;
        overflow:hidden;
    }

    .progress-fill{
        height:100%;
        width:0%;
        background:linear-gradient(
            to right,
            #10B981,
            #3B82F6
        );
        border-radius:20px;
        transition:0.3s;
    }

    .icon-btn{
        width:48px;
        height:48px;
        border:none;
        border-radius:12px;
        cursor:pointer;
        font-size:18px;
        background:white;
        transition:0.3s;
        box-shadow:0 4px 10px rgba(0,0,0,0.08);
    }

    .icon-btn:hover{
        transform:translateY(-2px);
    }

    .section-card{
        border-radius:18px;
        padding: 40px;
        margin-bottom: 30px;
        box-shadow:0 4px 10px rgba(0,0,0,0.1);
    }

    .section-title{
        font-size:26px;
        font-weight: 700;
        color: #000;
        margin-bottom:25px;
    }

    .industry-card{
        background:#DDEFD9;
        padding:25px;
    }

    .mbti-card{
        background:#E7E2F6;
        padding:25px;
    }

    .career-card{
        background:#F6E5D7;
        padding:25px;
    }

    .question-box{
        background:rgba(255,255,255,0.35);
        border-radius:14px;
        padding:25px;
        margin-bottom:20px;
    }

    .question-text{
        margin-bottom:20px;
        font-size:16px;
        font-weight:700;
        color:#444;
        line-height:1.6;
    }

    .likert-scale{
        display:grid;
        grid-template-columns:repeat(4, 1fr);
        gap:10px;
        margin-top:20px;
    }

    .likert-label{
        display:flex;
        flex-direction:column;
        align-items:center;
        text-align:center;
        cursor:pointer;
        width:100%;
    }

    .likert-text{
        font-size:11px;
        margin-bottom:10px;
        min-height:34px;
        color:#555;
    }

    .likert-label input{
        display:none;
    }

    .custom-radio{
        width:20px;
        height:20px;
        border-radius:50%;
        border:2px solid #ccc;
        transition:0.3s;
    }

    .likert-label:nth-child(1){
        color:#EF4444;
    }

    .likert-label:nth-child(2){
        color:#F97316;
    }

    .likert-label:nth-child(3){
        color:#84CC16;
    }

    .likert-label:nth-child(4){
        color:#22C55E;
    }

    .likert-label:nth-child(1) .custom-radio{
        border-color:#EF4444;
    }

    .likert-label:nth-child(2) .custom-radio{
        border-color:#F97316;
    }

    .likert-label:nth-child(3) .custom-radio{
        border-color:#84CC16;
    }

    .likert-label:nth-child(4) .custom-radio{
        border-color:#22C55E;
    }

    .likert-label input:checked + .custom-radio{
        background:currentColor;
        transform:scale(1.15);
    }

    .option-group{
        display:flex;
        flex-direction:column;
        gap:12px;
    }

    .option-group label{
        cursor:pointer;
        font-size:14px;
        line-height:1.5;
    }

    .submit-container{
        position:fixed;
        bottom:70px;
        right:20px;
        z-index:1000;
    }

    .submit-btn{
        padding:14px 34px;
        border:none;
        border-radius:12px;
        background:#2c5e77;
        color:white;
        cursor:pointer;
        font-weight:600;
        transition:0.3s;
        box-shadow:0 5px 15px rgba(0,0,0,0.2);
    }

    .submit-btn:hover{
        background:#1f4456;
        transform:translateY(-3px);
    }

    @media(min-width:640px){
        .submit-container{
            bottom:25px;
            right:40px;
        }
    }

    @media(max-width:640px){
        .page-content{
            padding-left:16px;
            padding-right:16px;
            padding-top:25px;
            padding-bottom:120px;
        }

        .page-title{
            padding-top:10px;
            display:flex;
            justify-content:space-between;
            align-items:flex-start;
            gap:12px;
        }

        .page-title h1{
            font-size:22px;
        }

        .page-title p{
            font-size:14px;
        }

        .section-card{
            padding:25px;
            border-radius:25px;
        }

        .section-title{
            font-size:20px;
        }

        .question-box{
            padding:20px;
            border-radius:18px;
        }

        .question-text{
            font-size:14px;
            line-height:1.5;
        }

        .desktop-actions{
            display:flex;
            gap:10px;
        }

        .sticky-controls{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
        }

        .progress-wrapper{
            margin:0;
            display:flex;
            flex-direction:column;
            justify-content:center;
            padding:10px;
        }

        .icon-btn{
            width:42px;
            height:42px;
            display:flex;
            align-items:center;
            justify-content:center;
        }

        .progress-info{
            font-size:12px;
        }

        .progress-bar{
            height:10px;
        }

        .likert-scale{
            gap:8px;
        }

        .likert-text{
            font-size:10px;
            min-height: 32px;
        }

        .custom-radio{
            width:18px;
            height:18px;
        }

        .submit-container{
            bottom:68px;
            right:15px;
        }

        .submit-btn{
            padding:12px 16px;
            font-size:13px;
        }

    }

</style>

</head>

<body>

    <form method="POST" action="process_test.php">
    
    <input type= "hidden" name= "attempt_id" value= "<?php echo $attempt_id;?>">

    <input type="hidden" name="type"     value="<?php echo $type; ?>">

    <div class= "page-content">
        <div class="top-header">
        <div class="page-title">
            <div>
                <h1>Career Test</h1>
                <p>Answer All the Questions</p>
            </div>

            <div class="desktop-actions">
                <button type="button"
                class="icon-btn"
                onclick="window.location.href='test.php'">
                    <i class="fa-solid fa-angle-left"></i>
                </button>

                <button type="submit"
                name="action"
                value="save"
                class="icon-btn">
                    <i class="fa-regular fa-floppy-disk"></i>
                </button>
            </div>
        </div>
        </div>

        <div class="sticky-controls">
            
            <div class="desktop-scroll-actions">
                <button type="button"
                class="icon-btn"
                onclick="window.location.href='test.php'">
                    <i class="fa-solid fa-angle-left"></i>
                </button>

                <button type="submit"
                name="action"
                value="save"
                class="icon-btn">
                    <i class="fa-regular fa-floppy-disk"></i>
                </button>
            </div>

            <div class="progress-wrapper">
                <div class="progress-info">
                    <span>Test Progress</span>
                    <span id="progress-text">0%</span>
                </div>

                <div class="progress-bar">
                    <div class="progress-fill"
                    id="progress-fill"></div>
                </div>
            </div>
        </div>
        
        <?php
        foreach($questions as $section => $section_questions){

            $section_class = "";

            if($section == "industry"){
                $section_class = "industry-card";
                $section_title = "Primary Industry Interest";
            }

            else if($section == "mbti"){
                $section_class = "mbti-card";
                $section_title = "MBTI Test";
            }

            else{
                $section_class = "career-card";
                $section_title = "Career Drivers";
            }

            echo "<div class='section-card $section_class'>";

            echo "<div class='section-title'>$section_title</div>";

            foreach($section_questions as $num => $q){

                echo "<div class='question-box'>";

                echo "<div class='question-text'>";
                echo "$num. " . $q['question'];
                echo "</div>";


                if($q['type'] == "industry"){

                    echo "<div class='option-group'>";

                    foreach($q['options'] as $index => $option){

                        $value = $index + 1;

                        $checked = "";

                        if(
                            isset($saved_ans[$num]) &&
                            in_array($value, $saved_ans[$num])
                        ){
                            $checked = "checked";
                        }

                        echo "
                        <label>

                            <input type='checkbox'
                            name='q".$num."[]'
                            value='$value'
                            $checked>

                            $option

                        </label>
                        ";
                    }

                    echo "</div>";
                }


                else if($q['type'] == "likert"){
                    if($section == "mbti"){
                        $labels = [
                            0 => "Extremely Disagree",
                            1 => "Disagree",
                            2 => "Agree",
                            3 => "Extremely Agree"
                        ];

                    }else{
                        $labels = [
                            0 => "Not Important",
                            1 => "Slightly Important",
                            2 => "Important",
                            3 => "Very Important"
                        ];
                    }

                    echo "<div class='likert-scale'>";
                    foreach($labels as $value => $label){
                       $checked = (
                            isset($saved_ans[$num]) &&
                            $saved_ans[$num][0] == $value
                        ) ? "checked" : "";

                        echo "
                        <label class='likert-label'>
                            <span class='likert-text'>
                                $label
                            </span>

                            <input type='radio'
                            name='q$num'
                            value='$value'
                            $checked>

                            <span class='custom-radio'></span>
                        </label>
                        ";
                    }

                    echo "</div>";
                }


                else if($q['type'] == "binary"){

                    echo "<div class='option-group'>";

                    foreach($q['options'] as $index => $option){

                        $value = $index + 1;

                        $checked = (
                            isset($saved_ans[$num]) &&
                            $saved_ans[$num][0] == $value
                        ) ? "checked" : "";

                        echo "
                        <label>
                            <input type='radio'
                            name='q$num'
                            value='$value'
                            $checked>
                            $option
                        </label>
                        ";
                    }

                    echo "</div>";
                }

                echo "</div>";
            }

            echo "</div>";
        }

        ?>


        <div class="submit-container">

            <button type="submit"
            name="action"
            value="submit"
            class="submit-btn">

                Submit Test

            </button>

        </div>

        </form>

    </div>

    <script>
        function updateProgress(){
            let totalQuestions =
            document.querySelectorAll(".question-box").length;

            let answered = 0;

            document.querySelectorAll(".question-box")
            .forEach(question => {

                let checked =
                question.querySelector(
                    "input:checked"
                );

                if(checked){
                    answered++;
                }

            });

            let percent =
            Math.round(
                (answered / totalQuestions) * 100
            );
            document.getElementById("progress-fill")
            .style.width = percent + "%";
            document.getElementById("progress-text")
            .innerText = percent + "%";
        }

        document.querySelectorAll("input")
        .forEach(input => {

            input.addEventListener(
                "change",
                updateProgress
            );
        });

        updateProgress();
    </script>

    <script>
        const topHeader = document.querySelector(".top-header");
        const stickyActions = document.querySelector(".desktop-scroll-actions");

        window.addEventListener("scroll", () => {

            const rect = topHeader.getBoundingClientRect();

            if(rect.bottom < 0){
                stickyActions.style.display = "flex";
            } else {
                stickyActions.style.display = "none";
            }
        });
    </script>

</body>
</html>
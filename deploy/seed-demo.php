<?php
declare(strict_types=1);

// Explicit, CLI-only, transactional fictional showcase data.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (getenv('DTECH_SEED_DEMO') !== '1') { exit(0); }
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../config/evolution.php';

$data = json_decode(<<<'DEMO_JSON'
{"users":[{"id":2,"username":"demo_math","name":"Demo Tavi Mirasen","role":"teacher","lrn":null,"grade":null},{"id":3,"username":"demo_programming","name":"Demo Luma Virelo","role":"teacher","lrn":null,"grade":null},{"id":4,"username":"990000000001","name":"Demo Pia Nelori","role":"learner","lrn":"990000000001","grade":7},{"id":5,"username":"990000000002","name":"Demo Timo Velari","role":"learner","lrn":"990000000002","grade":8},{"id":6,"username":"990000000003","name":"Demo Kira Solven","role":"learner","lrn":"990000000003","grade":9},{"id":7,"username":"990000000004","name":"Demo Ravi Malino","role":"learner","lrn":"990000000004","grade":10},{"id":8,"username":"990000000005","name":"Demo Sela Vantor","role":"learner","lrn":"990000000005","grade":11},{"id":9,"username":"990000000006","name":"Demo Niko Talumi","role":"learner","lrn":"990000000006","grade":12},{"id":10,"username":"990000000007","name":"Demo Ari Virel","role":"learner","lrn":"990000000007","grade":11},{"id":11,"username":"990000000008","name":"Demo Mira Lantoi","role":"learner","lrn":"990000000008","grade":12},{"id":12,"username":"demo_humanities","name":"Demo Casey Rivera","role":"teacher","lrn":null,"grade":null}],"subjects":[[2,"Mathematics"],[2,"Science"],[3,"Event Driven Programming"],[3,"Computer Programming (OOP)"],[12,"English"],[12,"Filipino"],[12,"Araling Panlipunan"],[12,"MAPEH"],[12,"TLE"]],"questions":[[1,4,"Mathematics",7,"How do I check a ratio?","Our class mixed two cups of dye with six cups of water. How do I simplify that ratio?"],[2,5,"Science",8,"Why does a cold glass get wet?","Water appears outside my glass. Where does it come from?"],[3,6,"Mathematics",9,"How do I isolate x?","I have 3x + 4 = 19. Which operation comes first?"],[4,7,"Science",10,"How can I compare seed growth fairly?","We want to test sunlight using two trays of seeds. What stays the same?"],[5,8,"Event Driven Programming",11,"When does a click handler run?","Does registering a callback run it immediately?"],[6,9,"Computer Programming (OOP)",12,"Can objects share a class but keep different values?","Two game characters need their own health values. How should I model them?"],[7,4,"Mathematics",9,"Which average resists an outlier?","One very large value changes our results. Should I use the mean or median?"],[8,5,"Science",10,"What does the slope on a distance graph mean?","My graph plots distance traveled against time. How can I interpret the slope?"],[9,6,"Event Driven Programming",11,"Why does one tap update my counter twice?","My setup runs whenever the panel opens. Where should I look?"],[10,7,"Computer Programming (OOP)",12,"Why use a private balance field?","What advantage does a deposit method have over direct access?"],[11,10,"English",8,"How do I support a claim in a paragraph?","My draft has a topic sentence. What should follow it?"],[12,11,"Filipino",7,"Paano pipili ng pamagat para sa buod?","Ano ang dapat kong hanapin sa teksto bago gumawa ng pamagat?"],[13,8,"TLE",11,"How do I plan a simple household budget?","I am listing needs and wants for our activity. How should I group my expenses?"],[14,5,"Araling Panlipunan",8,"What makes a primary historical source?","Is a diary written during an event a primary source? How is it different from a textbook?"],[15,6,"MAPEH",9,"How can I warm up safely before a dance activity?","What simple movements should I include before practicing our class routine?"],[16,9,"Event Driven Programming",12,"How can I prevent a button from submitting twice?","Our form accepts repeated clicks before the result arrives. How do I prevent duplicate actions?"]],"answers":[[1,1,11,"Divide both quantities by two to get one cup of dye for every three cups of water.",1],[2,1,10,"Try drawing two equal groups. Each contains one cup of dye and three cups of water.",1],[3,2,11,"Water vapor in the air cools on contact and condenses into droplets.",1],[4,2,10,"Dry the surface and watch droplets form again while the glass stays cold.",1],[5,3,11,"Subtract four from both sides, then divide by three to get five.",1],[6,3,10,"Check by substituting five. Three times five plus four equals nineteen.",1],[7,4,11,"Keep water, seed type, soil and temperature alike while varying light.",1],[8,4,10,"Measure both trays at the same time each day and record height changes.",1],[9,5,11,"Registration tells the program which function to call when a click occurs.",1],[10,5,10,"Log once during setup and once inside the handler, then click and compare.",1],[11,6,11,"Give each instance its own health field and initialize it in the constructor.",1],[12,6,9,"Create two characters, damage one, and inspect the health of the other.",1],[13,7,11,"Sort the values and use the median to describe the middle observation.",1],[14,7,9,"Compare the mean and median before and after adding the large value.",1],[15,8,11,"Distance change divided by elapsed time gives average speed over an interval.",1],[16,8,8,"Pick two points and keep the distance and time units in your answer.",0],[17,9,11,"Check whether setup attaches another listener each time the panel opens.",1],[18,9,8,"Register once or remove the existing handler when closing the panel.",0],[19,10,11,"The method can validate an amount before changing the private balance.",1],[20,10,8,"Put the rule in one method so all callers apply the same check.",0],[21,11,4,"Add a specific example and explain how it supports your claim.",0],[22,11,5,"Read the paragraph aloud and check whether each detail supports its topic.",0],[23,12,4,"Tukuyin ang pangunahing ideya at pumili ng maikling pamagat na tumutugma rito.",0],[24,12,5,"Basahin muli ang buod at tingnan kung sakop ng pamagat ang mahahalagang detalye.",0],[25,1,6,"Check the ratio by doubling both parts of 1 to 3. That gives the original 2 to 6.",0],[26,13,10,"Separate essential expenses from optional purchases first. Compare the total with your available budget, then revise optional expenses.",0],[27,14,11,"A diary written by a participant during the event is a primary source. A later textbook usually interprets evidence from that period.",0]],"votes":[[1,6],[1,7],[3,4],[3,6],[3,7],[5,4],[5,7],[7,4],[7,6],[9,4],[9,6],[9,7],[11,4],[11,6],[11,7],[13,6],[13,7],[15,4],[15,6],[15,7],[17,4],[17,7],[19,4],[19,6],[21,6],[21,7],[23,6],[23,7],[25,7]]}
DEMO_JSON
, true, 512, JSON_THROW_ON_ERROR);

function demo_date(int $days, int $hours = 0): string {
    return (new DateTimeImmutable('today'))->modify("-{$days} days")->modify("+{$hours} hours")->format('Y-m-d H:i:s');
}
function demo_xp(int $id, string $event, string $date): void {
    db_exec('INSERT INTO xp_logs (learner_id,action_type,xp_awarded,created_at) VALUES (?,?,?,?)',
        'isis', [$id,$event,XP_AWARDS[$event],$date]);
}

$conn = db();
if ((int) (db_one("SELECT GET_LOCK('dtech_demo_seed_v1',30) AS acquired")['acquired'] ?? 0) !== 1) {
    fwrite(STDERR, "Could not obtain demo seed lock.\n"); exit(1);
}
try {
    $conn->begin_transaction();
    $existing = 0;
    foreach ($data['users'] as $u) {
        $row = db_one('SELECT full_name,user_type FROM users WHERE username=? OR lrn=? FOR UPDATE', 'ss', [$u['username'],$u['username']]);
        if ($row) {
            if ($row['full_name'] !== $u['name'] || $row['user_type'] !== $u['role']) {
                throw new RuntimeException('Demo username collision; no data changed.');
            }
            $existing++;
        }
    }
    if ($existing === count($data['users'])) {
        $conn->rollback();
        echo "Demo accounts already present; seed skipped to avoid duplicates.\n";
        return;
    }
    if ($existing !== 0) { throw new RuntimeException('Partial demo accounts found; no data changed.'); }
    $uids = []; $qids = []; $aids = []; $questionDates = []; $answerDates = [];
    foreach ($data['users'] as $u) {
        // Individual unpredictable passwords. Authorized staff can reset them in the UI.
        db_exec('INSERT INTO users (username,password_hash,full_name,user_type,lrn,grade_level,created_at) VALUES (?,?,?,?,?,?,?)',
            'sssssis', [$u['username'], password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT),
                $u['name'], $u['role'], $u['lrn'], $u['grade'], demo_date(15,8)]);
        $uids[$u['id']] = $conn->insert_id;
    }
    foreach ($data['subjects'] as [$teacher,$subject]) {
        db_exec('INSERT INTO teacher_subjects (teacher_id,subject_tag) VALUES (?,?)','is',[$uids[$teacher],$subject]);
    }
    foreach ($data['questions'] as [$old,$learner,$subject,$grade,$title,$body]) {
        $days = 17 - $old;
        $date = demo_date($days,8);
        db_exec('INSERT INTO questions (learner_id,subject_tag,grade_level,title,body,created_at) VALUES (?,?,?,?,?,?)',
            'isisss',[$uids[$learner],$subject,$grade,$title,$body,$date]);
        $qids[$old] = $conn->insert_id;
        $questionDates[$old] = $days;
        demo_xp($uids[$learner],'question_posted',$date);
    }
    $answerAuthors = []; $verified = 0;
    foreach ($data['answers'] as [$old,$question,$learner,$body,$isVerified]) {
        $date = demo_date($questionDates[$question],10);
        db_exec('INSERT INTO answers (q_id,learner_id,body,created_at) VALUES (?,?,?,?)',
            'iiss',[$qids[$question],$uids[$learner],$body,$date]);
        $aids[$old] = $conn->insert_id;
        $answerDates[$old] = $questionDates[$question];
        $answerAuthors[$old] = $uids[$learner];
        demo_xp($uids[$learner],'answer_posted',$date);
        if ($isVerified) {
            db_exec('UPDATE answers SET is_teacher_verified=1,verification_xp=? WHERE ans_id=?',
                'ii',[XP_AWARDS['teacher_verified'],$aids[$old]]);
            db_exec('UPDATE learner_stats SET verified_answers_count=verified_answers_count+1 WHERE learner_id=?','i',[$uids[$learner]]);
            demo_xp($uids[$learner],'teacher_verified',demo_date($questionDates[$question],14));
            $verified++;
        }
    }
    foreach ($data['votes'] as [$answer,$voter]) {
        $date = demo_date($answerDates[$answer],12);
        db_exec('INSERT INTO answer_votes (ans_id,voter_id,awarded_xp,created_at) VALUES (?,?,?,?)',
            'iiis',[$aids[$answer],$uids[$voter],XP_AWARDS['answer_upvoted'],$date]);
        db_exec('UPDATE answers SET upvotes=upvotes+1 WHERE ans_id=?','i',[$aids[$answer]]);
        demo_xp($answerAuthors[$answer],'answer_upvoted',$date);
    }
    db_exec("INSERT INTO post_flags (target_type,target_id,flagged_by,reason,created_at) VALUES ('answer',?,?,?,?)",
        'iiss',[$aids[25],$uids[10],'Demo moderation: this appears to repeat the first solution. Please review.',demo_date(1,9)]);
    foreach ($data['users'] as $u) {
        if ($u['role'] === 'learner') {
            db_exec('UPDATE learner_stats SET pending_level_up=0 WHERE learner_id=?','i',[$uids[$u['id']]]);
        }
    }
    // Verify scoped balances and counters before committing any data.
    foreach ($data['users'] as $u) {
        if ($u['role'] !== 'learner') { continue; }
        $id = $uids[$u['id']];
        $check = db_one('SELECT s.xp_points,s.verified_answers_count,
            (SELECT COALESCE(SUM(xp_awarded),0) FROM xp_logs WHERE learner_id=s.learner_id) AS ledger,
            (SELECT COUNT(*) FROM answers WHERE learner_id=s.learner_id AND is_teacher_verified=1) AS verified
            FROM learner_stats s WHERE s.learner_id=?','i',[$id]);
        if (!$check || (int)$check['xp_points'] !== (int)$check['ledger'] ||
            (int)$check['verified_answers_count'] !== (int)$check['verified']) {
            throw new RuntimeException('Demo XP consistency check failed.');
        }
    }
    $conn->commit();
    echo 'Demo seed committed: '.count($data['users']).' accounts, '.count($qids).' questions, '.count($aids).' answers, '.$verified.' verified answers, '.count($data['votes'])." votes, 1 report.\n";
    foreach ($data['users'] as $u) {
        if ($u['role'] !== 'learner') { continue; }
        $rank = db_one('SELECT xp_points,evolution_tier FROM learner_stats WHERE learner_id=?','i',[$uids[$u['id']]]);
        echo 'Demo learner '.$u['username'].': '.$rank['xp_points'].' XP / '.$rank['evolution_tier']."\n";
    }
} catch (Throwable $failure) {
    $conn->rollback();
    fwrite(STDERR, "Demo seed failed: ".$failure->getMessage()."\n");
    exit(1);
} finally {
    db_one("SELECT RELEASE_LOCK('dtech_demo_seed_v1')");
}

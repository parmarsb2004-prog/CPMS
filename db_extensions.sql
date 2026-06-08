USE cpms_db;

ALTER TABLE students ADD COLUMN IF NOT EXISTS date_of_birth DATE DEFAULT NULL AFTER semester;
ALTER TABLE students ADD COLUMN IF NOT EXISTS gender VARCHAR(20) DEFAULT NULL AFTER date_of_birth;
ALTER TABLE students ADD COLUMN IF NOT EXISTS city VARCHAR(100) DEFAULT NULL AFTER gender;
ALTER TABLE students ADD COLUMN IF NOT EXISTS state VARCHAR(100) DEFAULT NULL AFTER city;
ALTER TABLE students ADD COLUMN IF NOT EXISTS pincode VARCHAR(10) DEFAULT NULL AFTER state;
ALTER TABLE students ADD COLUMN IF NOT EXISTS achievements JSON DEFAULT NULL AFTER projects;
ALTER TABLE students ADD COLUMN IF NOT EXISTS certifications JSON DEFAULT NULL AFTER achievements;
ALTER TABLE students ADD COLUMN IF NOT EXISTS extra_curricular JSON DEFAULT NULL AFTER certifications;
ALTER TABLE students ADD COLUMN IF NOT EXISTS profile_summary TEXT DEFAULT NULL AFTER extra_curricular;
ALTER TABLE students ADD COLUMN IF NOT EXISTS profile_completion_score INT NOT NULL DEFAULT 0 AFTER profile_summary;
ALTER TABLE students ADD COLUMN IF NOT EXISTS profile_complete TINYINT(1) NOT NULL DEFAULT 0 AFTER profile_completion_score;

ALTER TABLE job_drives ADD COLUMN IF NOT EXISTS required_skills JSON DEFAULT NULL AFTER eligibility_branches;

ALTER TABLE applications ADD COLUMN IF NOT EXISTS ats_breakdown JSON DEFAULT NULL AFTER ats_score;
ALTER TABLE applications ADD COLUMN IF NOT EXISTS calculated_at TIMESTAMP NULL DEFAULT NULL AFTER ats_breakdown;

CREATE TABLE IF NOT EXISTS resumes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL UNIQUE,
    html_content LONGTEXT NOT NULL,
    pdf_path VARCHAR(255) DEFAULT NULL,
    source_hash VARCHAR(64) DEFAULT NULL,
    generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_resumes_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS resume_uploads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) DEFAULT NULL,
    mime_type VARCHAR(100) DEFAULT NULL,
    file_size INT DEFAULT NULL,
    ats_score INT NOT NULL DEFAULT 0,
    scanned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    content_hash VARCHAR(64) DEFAULT NULL,
    note VARCHAR(255) DEFAULT NULL,
    skills_match INT NOT NULL DEFAULT 0,
    formatting_score INT NOT NULL DEFAULT 0,
    section_score INT NOT NULL DEFAULT 0,
    education_score INT NOT NULL DEFAULT 0,
    skills_score INT NOT NULL DEFAULT 0,
    projects_score INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_resume_uploads_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

CREATE INDEX idx_resume_uploads_student_time ON resume_uploads(student_id, scanned_at);

ALTER TABLE resume_uploads ADD COLUMN IF NOT EXISTS education_score INT NOT NULL DEFAULT 0;
ALTER TABLE resume_uploads ADD COLUMN IF NOT EXISTS skills_score INT NOT NULL DEFAULT 0;
ALTER TABLE resume_uploads ADD COLUMN IF NOT EXISTS projects_score INT NOT NULL DEFAULT 0;

ALTER TABLE recruiters ADD COLUMN IF NOT EXISTS status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending' AFTER industry_type;
ALTER TABLE recruiters ADD COLUMN IF NOT EXISTS profile_complete TINYINT(1) NOT NULL DEFAULT 0 AFTER status;

ALTER TABLE recruiters
    MODIFY COLUMN status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending';

UPDATE recruiters r
JOIN users u ON u.id = r.user_id
SET r.status = CASE
    WHEN u.is_approved = 1 THEN 'Approved'
    ELSE 'Pending'
END;

UPDATE recruiters
SET profile_complete = 1
WHERE profile_complete = 0
  AND company_name IS NOT NULL AND company_name <> ''
  AND hr_name IS NOT NULL AND hr_name <> '';

ALTER TABLE job_drives
    MODIFY COLUMN status ENUM('Open', 'Closed', 'Upcoming', 'Paused') NOT NULL DEFAULT 'Open';

-- Scope user uniqueness by role (allow same email/phone across different roles)
ALTER TABLE users DROP INDEX email;
ALTER TABLE users DROP INDEX phone;
ALTER TABLE users DROP INDEX roll_number;
ALTER TABLE users ADD UNIQUE INDEX uniq_users_email_role (email, role);
ALTER TABLE users ADD UNIQUE INDEX uniq_users_phone_role (phone, role);
ALTER TABLE users ADD UNIQUE INDEX uniq_users_roll_role (roll_number, role);

CREATE INDEX idx_users_role_approved ON users(role, is_approved);
CREATE INDEX idx_students_branch_cgpa ON students(branch, cgpa);
CREATE INDEX idx_recruiters_company ON recruiters(company_name);
CREATE INDEX idx_job_drives_status_date ON job_drives(status, last_date);
CREATE INDEX idx_applications_student_status ON applications(student_id, status);
CREATE INDEX idx_applications_drive_status ON applications(drive_id, status);
CREATE INDEX idx_applications_drive_ats ON applications(drive_id, ats_score);
CREATE INDEX idx_notifications_user_read ON notifications(user_id, is_read);
CREATE INDEX idx_quiz_scores_student_date ON quiz_scores(student_id, date);
CREATE INDEX idx_rounds_drive_result ON rounds(drive_id, result);
CREATE INDEX idx_students_completion ON students(profile_completion_score, placement_status);

INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option)
SELECT 'quant', 'If a train travels 360 km in 4 hours, what is its speed in km/h?', '80', '90', '100', '120', 'B'
WHERE NOT EXISTS (SELECT 1 FROM quiz_questions WHERE category = 'quant');

INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option)
SELECT 'logical', 'Find the next number: 2, 6, 12, 20, 30, ?', '40', '42', '44', '46', 'B'
WHERE NOT EXISTS (SELECT 1 FROM quiz_questions WHERE category = 'logical');

INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option)
SELECT 'verbal', 'Choose the synonym of BENEVOLENT:', 'Cruel', 'Kind', 'Angry', 'Sad', 'B'
WHERE NOT EXISTS (SELECT 1 FROM quiz_questions WHERE category = 'verbal');

-- Clear old quiz questions and add comprehensive question bank
TRUNCATE TABLE quiz_questions;

-- QUANTITATIVE QUESTIONS (10 per level = 50 total)

-- Level 1 Easy
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('quant','What is 15% of 200?','25','30','35','40','B'),
('quant','If x + 5 = 12, what is x?','5','6','7','8','C'),
('quant','A train travels 60 km in 1 hour. Speed is?','50 km/h','60 km/h','70 km/h','80 km/h','B'),
('quant','What is the square of 12?','124','144','132','148','B'),
('quant','LCM of 4 and 6 is?','12','24','8','6','A'),
('quant','25% of 80 is?','15','20','25','30','B'),
('quant','What is 100 divided by 4?','20','25','30','40','B'),
('quant','If a dozen costs 60, one costs?','4','5','6','7','B'),
('quant','Area of square with side 5 cm?','20','25','30','35','B'),
('quant','Simple interest on 1000 at 5% for 2 years?','50','100','150','200','B');

-- Level 2 Medium Quant
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('quant','A shopkeeper buys at 400 sells at 500. Profit %?','20%','25%','30%','15%','B'),
('quant','If 3x - 7 = 20, what is x?','7','8','9','10','C'),
('quant','Speed 60 km/h, distance 150 km. Time taken?','2 hrs','2.5 hrs','3 hrs','3.5 hrs','B'),
('quant','HCF of 24 and 36?','6','8','12','18','C'),
('quant','If 20% of a number is 50, the number is?','200','225','250','275','C'),
('quant','A pipe fills tank in 6 hrs. In 2 hrs what fraction?','1/4','1/3','1/2','2/3','B'),
('quant','Average of 10,20,30,40,50?','25','30','35','40','B'),
('quant','Compound interest on 1000 at 10% for 2 years?','200','210','220','190','B'),
('quant','A runs 3x faster than B. B takes 30 mins. A takes?','5 mins','10 mins','15 mins','20 mins','B'),
('quant','Ratio 3:4, total is 56. Smaller part is?','21','24','28','18','B');

-- Level 3 Hard Quant
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('quant','Two pipes fill tank in 12 and 15 hrs. Together in?','6.67 hrs','7 hrs','8 hrs','5 hrs','A'),
('quant','A boat speed 10 kmph, stream 2 kmph. Upstream speed?','8 kmph','10 kmph','12 kmph','6 kmph','A'),
('quant','If 40% of (x+y)=60% of (x-y), then x/y=?','4','5','3','2','B'),
('quant','Perimeter of rectangle 48cm, length 14cm. Breadth?','10 cm','12 cm','14 cm','16 cm','A'),
('quant','A works 6 days, B works 4 days to finish. Together?','2.4 days','3 days','2 days','3.5 days','A'),
('quant','Percentage increase from 80 to 100?','20%','25%','30%','15%','B'),
('quant','Train 240m long crosses 160m bridge at 40 m/s. Time?','8 sec','10 sec','12 sec','6 sec','B'),
('quant','Mean of first 10 natural numbers?','5','5.5','6','4.5','B'),
('quant','If 5 pencils cost 35, 8 pencils cost?','54','56','58','60','B'),
('quant','Difference between CI and SI at 10% for 2 yrs on 5000?','50','60','70','80','A');

-- Level 4 Very Hard Quant
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('quant','A can do work in 15 days. B is 50% more efficient. B finishes in?','10 days','8 days','12 days','7 days','A'),
('quant','Sum of angles of a pentagon?','540','360','720','480','A'),
('quant','√(0.0625) = ?','0.025','0.25','2.5','0.0025','B'),
('quant','Rs 800 becomes Rs 1000 in 5 yrs SI. Rate?','5%','4%','6%','3%','A'),
('quant','Mixture of 20L milk 5L water. Add 5L water. Milk%?','60%','64%','66.67%','70%','C'),
('quant','If log(2)=0.301, log(8)=?','0.602','0.903','1.204','0.801','B'),
('quant','2 numbers differ by 5, product 84. Larger number?','12','14','15','11','A'),
('quant','At 8% CI annually, amount doubles in approx years?','9','8','7','10','A'),
('quant','Triangle sides 5,12,13 — it is?','Acute','Right angled','Obtuse','Equilateral','B'),
('quant','If P varies as Q squared, P=36 when Q=3. P when Q=5?','100','90','80','120','A');

-- Level 5 Extreme Quant
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('quant','Digit sum property: 27 * 63 ends in digit?','1','2','3','4','A'),
('quant','If geometric mean of 2 and x is 6, x=?','16','18','20','22','B'),
('quant','Remainder when 2^100 is divided by 3?','0','1','2','None','B'),
('quant','A clock gains 10 mins/day. Correct at noon Mon. Next correct time?','72 days later noon','36 days later noon','144 days later noon','48 days later noon','A'),
('quant','Root of 2x^2 - 7x + 3 = 0 are?','3 and 0.5','2 and 1.5','4 and 0.25','None','A'),
('quant','Harmonic mean of 2, 3, and 6 is?','3','2.5','4','3.5','A'),
('quant','Probability of 2 sixes in 3 dice throws?','1/8','5/72','1/12','3/36','B'),
('quant','Find x: 3^(x+1) = 9^(x-2)','5','7','6','4','B'),
('quant','Series: 1,4,9,16,? next 3 terms?','25,36,49','24,35,48','26,38,52','None','A'),
('quant','Max value of sinA + cosA is?','1','√2','2','1.5','B');

-- LOGICAL REASONING QUESTIONS

-- Level 1 Easy Logical
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('logical','All cats are animals. Some animals are dogs. Conclusion?','Some cats are dogs','No cats are dogs','Some dogs may be cats','Cannot determine','D'),
('logical','Next in series: 2, 4, 6, 8, ?','9','10','11','12','B'),
('logical','Monday is 2 days after Saturday. What day is 3 days before Wednesday?','Sunday','Monday','Tuesday','Saturday','A'),
('logical','If APPLE = 50, ORANGE = ?','63','65','67','60','B'),
('logical','Find the odd one: Rose, Jasmine, Lily, Carrot','Rose','Jasmine','Lily','Carrot','D'),
('logical','Pointing to a boy, girl says "his mother is my father''s only daughter". Relation?','Son','Brother','Nephew','Cousin','A'),
('logical','A is older than B. C is younger than A. B is older than C. Youngest?','A','B','C','Cannot determine','C'),
('logical','Next: A, C, E, G, ?','H','I','J','K','B'),
('logical','Mirror image: p becomes?','q','d','b','p','C'),
('logical','If 2+3=10, 3+4=21, 4+5=36, then 5+6=?','55','56','60','65','A');

-- Level 2 Medium Logical
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('logical','If TEACHER is coded as VGCEJGT, STUDENT is?','UVWFGPV','UVWFGPW','UTWFGPV','UVWEGPV','A'),
('logical','Series: 3, 6, 11, 18, 27, ?','36','38','40','42','B'),
('logical','Book : Library :: Fish : ?','River','Aquarium','Sea','Water','B'),
('logical','If 30% are engineers, 40% doctors and rest managers. If 300 people, managers?','90','60','100','80','A'),
('logical','Find missing: 2, 3, 5, 8, 12, 17, 23, ?','28','29','30','31','C'),
('logical','A man walks 5 km North, turns right 3 km, turns right 5 km. Distance from start?','3 km','5 km','8 km','2 km','A'),
('logical','Blood relation: If P is Q''s father, Q is R''s sister, then P is R''s?','Father','Grandfather','Uncle','Brother','A'),
('logical','Series: J, F, M, A, M, J, ?','J','K','L','A','A'),
('logical','Odd one: 121, 144, 169, 196, 225, 256, 280','225','256','280','169','C'),
('logical','Decode: FRIEND = GSJFOE. Then GHOST = ?','HIPTU','HIQTU','HIPSU','HIQSU','A');

-- Level 3 Hard Logical
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('logical','5 friends in a row. A is left of B, C is right of B, D is right of C, E is leftmost. Order?','E A B C D','E B A C D','A E B C D','E A C B D','A'),
('logical','Series: 1, 2, 4, 7, 11, 16, 22, ?','28','29','30','31','C'),
('logical','All P are Q. No Q is R. Conclusion?','No P is R','Some P is R','All P is R','Cannot say','A'),
('logical','Complete: ACE : BDF :: GIK : ?','HJL','IJK','HJK','GJL','A'),
('logical','Cube: 6 faces. A cube is cut into 27 smaller cubes. Cubes with 0 faces painted?','1','6','8','0','A'),
('logical','Arrange: TAEPRCHS is an anagram of?','CHAPTERS','SCRATCHE','SNATCHER','SEARCHES','A'),
('logical','Series pattern: 2, 6, 12, 20, 30, 42, ?','54','56','58','60','B'),
('logical','If DANGER = 1, HUNGER = 2, what is LINGER = ?','3','4','5','6','A'),
('logical','A says B lies, B says C lies, C says A and B both lie. Who lies?','A and B','B and C','Only C','Cannot determine','C'),
('logical','Square ABCD, point E is midpoint of CD. AE and BD intersect at?','Centre','2/3 from A','1/3 from B','3/4 from A','C');

-- Level 4 Very Hard Logical
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('logical','In 6x6 grid, rook moves from A1 to F6. Minimum moves?','2','3','4','5','A'),
('logical','Series: 3, 8, 15, 24, 35, 48, ?','60','63','64','66','B'),
('logical','Syllogism: No manager is worker. All workers are employees. Some employees are managers. Valid?','Yes','No — first two only','No — contradicts premise 1','Indeterminate','C'),
('logical','4 digit number, first=last, second=third. Divisible by 11. Number is?','1221','1331','1441','All of these','D'),
('logical','A beats B by 10m in 100m race. B beats C by 10m in 100m. A beats C by?','20m','19m','21m','18m','B'),
('logical','Dice: 1 opp 6, 2 opp 5, 3 opp 4. Sum of all visible faces when 3 on top?','12','14','15','13','C'),
('logical','Clock at 3:15, angle between hands?','0°','7.5°','15°','22.5°','B'),
('logical','Pattern: 1,1,2,3,5,8,13,21 — what is sum of 10th and 12th terms?','232','233','234','235','B'),
('logical','Three switches, one bulb. You can enter room once. How to find correct switch?','Cannot be done','Turn 1 on for 10 min, off, turn 2 on, enter','Random guess','Turn all on','B'),
('logical','Race: A gives B 20m start in 200m. A gives C 38m start. B gives C how much?','20m','22.5m','25m','18m','B');

-- Level 5 Extreme Logical
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('logical','Knights always truth, Knaves always lie. A says "B is knight". B says "A is knave". Who?','Both knights','Both knaves','A knight B knave','A knave B knight','C'),
('logical','100 lockers, 100 students. Student i toggles multiples of i. Open lockers after?','10 lockers','Perfect squares remain open','Even lockers','Prime lockers','B'),
('logical','Minimum weighings to find 1 heavy coin in 12 using balance scale?','2','3','4','5','B'),
('logical','N people shake hands once. 28 handshakes. N=?','7','8','9','10','B'),
('logical','Series: 0,1,1,2,3,5,8,13,21 — 20th Fibonacci number?','6765','4181','10946','2584','A'),
('logical','Paradox: "This statement is false" is?','True','False','Neither','Both true and false','C'),
('logical','Blue-eyes puzzle: 100 blue-eyed on island. On day 1 told "at least 1 has blue eyes". Leave when?','Day 100','Day 1','Day 50','Never','A'),
('logical','If you have 2 eggs and 100-floor building, minimum drops to find critical floor?','14','13','15','16','A'),
('logical','Gray code next after 0110 is?','0111','0101','0100','1110','C'),
('logical','Monty Hall: Car behind 1 of 3 doors. Pick door 1, host opens door 3 (goat). Switch?','Stay — 50/50','Switch — 2/3 win chance','Stay — 2/3 win chance','Doesnt matter','B');

-- VERBAL ABILITY QUESTIONS

-- Level 1 Easy Verbal
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('verbal','Synonym of HAPPY?','Sad','Angry','Joyful','Tired','C'),
('verbal','Antonym of BIG?','Huge','Large','Small','Tiny','C'),
('verbal','Fill: She ___ to school every day.','go','goes','gone','going','B'),
('verbal','Correct spelling?','Recieve','Receive','Receve','Reecive','B'),
('verbal','One word: Fear of water?','Hydrophobia','Claustrophobia','Acrophobia','Xenophobia','A'),
('verbal','Plural of CHILD?','Childs','Childes','Children','Childern','C'),
('verbal','Past tense of RUN?','Runned','Ran','Runs','Running','B'),
('verbal','Idiom meaning of "Bite the bullet"?','Be brave and endure','Get shot','Eat hastily','Start a fight','A'),
('verbal','Choose correct: Neither of them ___ correct.','are','were','is','be','C'),
('verbal','Synonym of DIFFICULT?','Easy','Simple','Hard','Clear','C');

-- Level 2 Medium Verbal
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('verbal','Antonym of LOQUACIOUS?','Talkative','Verbose','Taciturn','Garrulous','C'),
('verbal','Fill: The committee ___ its decision yesterday.','announce','announced','announcing','announces','B'),
('verbal','Word meaning EPHEMERAL?','Lasting','Short-lived','Important','Strange','B'),
('verbal','Error: "He is one of the student who has passed."','is','one of','who has','passed','C'),
('verbal','Analogy: Doctor : Hospital :: Teacher : ?','Book','School','Student','Classroom','B'),
('verbal','Sentence: "He said that he will come." Correct?','Correct','Will→would','He→they','Said→told','B'),
('verbal','Synonym of AMELIORATE?','Worsen','Improve','Maintain','Change','B'),
('verbal','Active: "The letter was written by him." Passive is?','He wrote the letter','He has written the letter','He writes the letter','He had written','A'),
('verbal','One word for "government by the people"?','Monarchy','Oligarchy','Democracy','Theocracy','C'),
('verbal','Fill: I wish I ___ taller.','am','was','were','be','C');

-- Level 3 Hard Verbal
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('verbal','Antonym of PERSPICACIOUS?','Astute','Obtuse','Shrewd','Clever','B'),
('verbal','Para jumble: (P)He failed. (Q)He tried hard. (R)Despite this. (S)He did not give up. Correct order?','QRPS','QPRS','RQPS','PQRS','B'),
('verbal','Error: "Each of the boys were given a prize."','Each','of the boys','were','given a prize','C'),
('verbal','Meaning of SYCOPHANT?','Leader','Flatterer','Scholar','Critic','B'),
('verbal','Fill: No sooner ___ he left than it started raining.','had','did','has','was','A'),
('verbal','Analogy: Prologue : Play :: Preface : ?','Book','Chapter','Author','Novel','A'),
('verbal','Vocabulary: ENERVATE means?','Energize','Weaken','Strengthen','Confuse','B'),
('verbal','Sentence type: "What a beautiful day!" is?','Declarative','Interrogative','Exclamatory','Imperative','C'),
('verbal','Fill: It is high time you ___ your homework.','do','did','have done','are doing','B'),
('verbal','Idiom: "Burn the midnight oil" means?','Work late at night','Set fire','Waste resources','Be lazy','A');

-- Level 4 Very Hard Verbal
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('verbal','Cloze test word: The policy has been met with widespread ___ from critics.','approbation','apprehension','opprobrium','oppression','C'),
('verbal','Analogy: Archipelago : Islands :: Constellation : ?','Stars','Planets','Galaxies','Moons','A'),
('verbal','Meaning of ESCHATOLOGICAL?','Concerning end times','Science of insects','Study of fossils','Art of writing','A'),
('verbal','Fill: Hardly ___ entered when the lights went out.','had he','he had','did he','he did','A'),
('verbal','Error: "The data is inconclusive and needs further analysis."','data','is','inconclusive','needs','B'),
('verbal','Synonym of PROPITIOUS?','Unfavorable','Auspicious','Dangerous','Indifferent','B'),
('verbal','Sentence correction: "Between you and I, this is wrong."','Between you and me','Between you and myself','Between I and you','No error','A'),
('verbal','Vocabulary: PANEGYRIC?','Harsh criticism','Formal praise','Neutral report','Satire','B'),
('verbal','Analogy: Pedagogy : Teaching :: Epistemology : ?','Knowledge','Memory','Language','Logic','A'),
('verbal','Fill: The accused was acquitted ___ all charges.','from','of','for','on','B');

-- Level 5 Extreme Verbal
INSERT INTO quiz_questions (category, question, option_a, option_b, option_c, option_d, correct_option) VALUES
('verbal','Antonym of TENDENTIOUS?','Biased','Impartial','Opinionated','Prejudiced','B'),
('verbal','HAPAX LEGOMENON refers to?','Repeated phrase','Word occurring once in corpus','Ancient language','Grammar rule','B'),
('verbal','Fill: Were it not ___ his help, we would have failed.','for','of','to','with','A'),
('verbal','Vocabulary: TMESIS?','Omission of letters','Insertion of word in compound','Repetition','Reversal','B'),
('verbal','Rhetorical device: "The pen is mightier than the sword"?','Simile','Metaphor','Oxymoron','Personification','B'),
('verbal','Analogy: Synecdoche : Part-to-whole :: Metonymy : ?','Contrast','Association','Exaggeration','Inversion','B'),
('verbal','Error: "None of the students have submitted their assignment."','None','have submitted','their','assignment','A'),
('verbal','Meaning of WELTANSCHAUUNG?','World view','Sadness','Longing','Wanderlust','A'),
('verbal','Fill: I would rather you ___ late than never.','come','came','had come','have come','B'),
('verbal','Vocabulary: SESQUIPEDALIAN person?','Uses long words','Speaks fast','Talks too much','Stays silent','A');

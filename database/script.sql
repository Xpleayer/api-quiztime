create table Quizzes
(
    QuizId      int auto_increment
        primary key,
    Name        varchar(255)                           not null,
    Description text                                   null,
    CreatedDate datetime   default current_timestamp() null,
    IsActive    tinyint(1) default 1                   null
);

create table Questions
(
    QuestionId    int auto_increment
        primary key,
    QuizId        int            not null,
    QuestionText  text           not null,
    ImagePath     varchar(500)   null,
    OrderIndex    int default 0  not null,
    TimerDuration int default 30 null,
    constraint Questions_ibfk_1
        foreign key (QuizId) references Quizzes (QuizId)
            on delete cascade,
    constraint chk_timer
        check (`TimerDuration` between 10 and 300)
);

create table Answers
(
    AnswerId     int auto_increment
        primary key,
    QuestionId   int                       not null,
    AnswerText   text                      not null,
    OptionLetter enum ('A', 'B', 'C', 'D') not null,
    IsCorrect    tinyint(1) default 0      null,
    constraint Answers_ibfk_1
        foreign key (QuestionId) references Questions (QuestionId)
            on delete cascade,
    constraint chk_option_letter
        check (`OptionLetter` in ('A', 'B', 'C', 'D'))
);

create index idx_question
    on Answers (QuestionId);

create definer = `pop_quize_db-user`@`%` trigger trg_check_answer_count_before_insert
    before insert
    on Answers
    for each row
BEGIN
    DECLARE answer_count INT;

    SELECT COUNT(*) INTO answer_count
    FROM Answers
    WHERE QuestionId = NEW.QuestionId;

    IF answer_count >= 4 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'A question can only have 4 answers';
    END IF;
END;

create definer = `pop_quize_db-user`@`%` trigger trg_check_correct_answer_before_insert
    before insert
    on Answers
    for each row
BEGIN
    DECLARE correct_count INT;

    -- Tel hoeveel correcte antwoorden er al zijn voor deze vraag
    SELECT COUNT(*) INTO correct_count
    FROM Answers
    WHERE QuestionId = NEW.QuestionId AND IsCorrect = TRUE;

    -- Als we een correct antwoord toevoegen en er is er al een
    IF NEW.IsCorrect = TRUE AND correct_count >= 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'A question can only have one correct answer';
    END IF;
END;

create definer = `pop_quize_db-user`@`%` trigger trg_check_correct_answer_before_update
    before update
    on Answers
    for each row
BEGIN
    DECLARE correct_count INT;

    -- Tel hoeveel correcte antwoorden er zijn (exclusief de huidige)
    SELECT COUNT(*) INTO correct_count
    FROM Answers
    WHERE QuestionId = NEW.QuestionId
      AND IsCorrect = TRUE
      AND AnswerId != NEW.AnswerId;

    -- Als we een correct antwoord maken en er is er al een
    IF NEW.IsCorrect = TRUE AND correct_count >= 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'A question can only have one correct answer';
    END IF;
END;

create definer = `pop_quize_db-user`@`%` trigger trg_check_minimum_answers_before_delete
    before delete
    on Answers
    for each row
BEGIN
    DECLARE answer_count INT;

    SELECT COUNT(*) INTO answer_count
    FROM Answers
    WHERE QuestionId = OLD.QuestionId;

    -- We staan toe om te verwijderen als er meer dan 4 zijn (cleanup)
    -- Of als de hele vraag wordt verwijderd (CASCADE)
    IF answer_count <= 4 THEN
        -- Check of de parent question nog bestaat
        IF EXISTS (SELECT 1 FROM Questions WHERE QuestionId = OLD.QuestionId) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Cannot delete answer: question must have at least 4 answers';
        END IF;
    END IF;
END;

create index idx_order
    on Questions (QuizId, OrderIndex);

create index idx_quiz
    on Questions (QuizId);

create index idx_active
    on Quizzes (IsActive);

create index idx_created
    on Quizzes (CreatedDate);



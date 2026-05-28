<?php (new PDO("sqlite:database/gym.db"))->exec(file_get_contents("database/schema.sql")); echo "Done!";

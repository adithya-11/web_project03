<?php
// Credentials never live in this repository. They come from PUZZLE_DB_* environment variables or,
// when the web server cannot set those (Codd's shared Apache), from an INI file OUTSIDE the web root:
// PUZZLE_DB_CONFIG if set, otherwise ~/winter_workshop.ini (three levels above includes/).
function setting(string $name): ?string {
    static $file;
    $value=getenv($name);
    if ($value!==false && $value!=='') return $value;
    if ($file===null) {
        $path=getenv('PUZZLE_DB_CONFIG')?:dirname(__DIR__,3).'/winter_workshop.ini';
        $file=is_readable($path)?(parse_ini_file($path)?:[]):[];
    }
    return isset($file[$name])?(string)$file[$name]:null;
}
// Codd guarantees mysqli; pdo_mysql is used when present. Both paths expose the same small
// interface (prepare/execute → fetch, fetchAll, fetchColumn, rowCount, foreach) and both throw
// PDOException with SQLSTATE '23000' for constraint violations, so callers never care which ran.
// Force one with PUZZLE_DB_DRIVER=pdo|mysqli.
if (!class_exists('PDOException')) {
    class PDOException extends RuntimeException {}
}
function db() {
    static $connection;
    if (!$connection) {
        // Application-scoped outage drill (rubric F1): set PUZZLE_SIMULATE_OUTAGE = "1" in this app's
        // settings to make every database call fail as if MySQL were unreachable. Shared Codd services
        // are never touched; set it back to "0" to recover.
        if (setting('PUZZLE_SIMULATE_OUTAGE')==='1') throw new PDOException('Simulated database outage (PUZZLE_SIMULATE_OUTAGE=1).');
        $host=setting('PUZZLE_DB_HOST');
        $port=(int)(setting('PUZZLE_DB_PORT')?:3306);
        $name=setting('PUZZLE_DB_NAME');
        $driver=setting('PUZZLE_DB_DRIVER')?:(class_exists('PDO')&&in_array('mysql',PDO::getAvailableDrivers(),true)?'pdo':'mysqli');
        if ($driver==='pdo') {
            $connection=new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
                setting('PUZZLE_DB_USER'),setting('PUZZLE_DB_PASS'),[
                    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES=>false,
                    PDO::ATTR_TIMEOUT=>5
                ]);
        } else {
            $connection=new MysqliConnection($host,$port,$name,setting('PUZZLE_DB_USER'),setting('PUZZLE_DB_PASS'));
        }
    }
    return $connection;
}
function query(string $sql, ...$values) {
    $stmt = db()->prepare($sql);
    $stmt->execute($values);
    return $stmt;
}
function asPdoException(mysqli_sql_exception $e): PDOException {
    $state=in_array($e->getCode(),[1062,1451,1452,1216,1217,1586,3819],true)?'23000':'HY000';
    return new MysqliException($e->getMessage(),$state,$e);
}
// Carries a PDO-style string SQLSTATE so catch (PDOException) and getCode()==='23000' keep working.
class MysqliException extends PDOException {
    function __construct(string $message,string $state,?Throwable $previous) {
        parent::__construct($message,0,$previous);
        $this->code=$state;
    }
}
class MysqliConnection {
    public mysqli $link;
    private bool $open=false;
    function __construct($host,$port,$name,$user,$pass) {
        mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
        try {
            $this->link=mysqli_init();
            $this->link->options(MYSQLI_OPT_CONNECT_TIMEOUT,5);
            $this->link->real_connect($host,$user,$pass,$name,$port);
            $this->link->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) { throw asPdoException($e); }
    }
    function prepare(string $sql) { return new MysqliResult($this->link,$sql); }
    function lastInsertId() { return (string)$this->link->insert_id; }
    function inTransaction() { return $this->open; }
    function beginTransaction() { $this->call(fn()=>$this->link->begin_transaction()); $this->open=true; }
    function commit() { $this->call(fn()=>$this->link->commit()); $this->open=false; }
    function rollBack() { $this->open=false; $this->call(fn()=>$this->link->rollback()); }
    private function call(callable $f) { try { return $f(); } catch (mysqli_sql_exception $e) { throw asPdoException($e); } }
}
class MysqliResult implements IteratorAggregate {
    private array $rows=[]; private int $at=0; private int $affected=0;
    function __construct(private mysqli $link,private string $sql) {}
    function execute(array $values) {
        try {
            $stmt=$this->link->prepare($this->sql);
            if ($values) {
                $types='';
                foreach ($values as $v) $types.=is_int($v)||is_bool($v)?'i':(is_float($v)?'d':'s');
                $values=array_map(fn($v)=>is_bool($v)?(int)$v:$v,$values);
                $stmt->bind_param($types,...$values);
            }
            $stmt->execute();
            $result=$stmt->get_result();
            $this->rows=$result?$result->fetch_all(MYSQLI_ASSOC):[];
            $this->affected=$stmt->affected_rows;
            $stmt->close();
        } catch (mysqli_sql_exception $e) { throw asPdoException($e); }
        return true;
    }
    function fetch() { return $this->rows[$this->at++]??false; }
    function fetchAll() { return $this->rows; }
    function fetchColumn() { $r=$this->fetch(); return $r===false?false:array_values($r)[0]; }
    function rowCount() { return max(0,$this->affected); }
    function getIterator(): Iterator { return new ArrayIterator($this->rows); }
}
function row(string $sql, ...$values) {
    return query($sql,...$values)->fetch();
}
function transaction(callable $task) {
    db()->beginTransaction();
    try {
        $value = $task();
        db()->commit();
        return $value;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

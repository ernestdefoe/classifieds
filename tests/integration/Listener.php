<?php

namespace ErnestDefoe\Classifieds\Tests\integration;

/**
 * A web server on this machine for one request, in a process of its own. A
 * request to a host that doesn't exist arrives here only if it is really tied
 * to the address it was given: looked up a second time, it would go nowhere.
 */
class Listener
{
    public int $port = 0;

    /** @var resource */
    private $process;

    /** @var resource */
    private $output;

    /** @param list<int> $ports the first free one is taken; 0 is any */
    public function __construct(string $answer, array $ports)
    {
        $code = 'foreach (explode(",", $argv[1]) as $p) { if ($s = @stream_socket_server("tcp://127.0.0.1:$p")) break; }'
            .'echo parse_url("tcp://".stream_socket_get_name($s, false), PHP_URL_PORT), "\n";'
            .'$answer = stream_get_contents(STDIN); $c = @stream_socket_accept($s, 60);'
            .'if ($c) { fread($c, 8192); @fwrite($c, $answer); fclose($c); } echo $c ? "hit" : "none", "\n";';
        $this->process = proc_open([PHP_BINARY, '-r', $code, implode(',', $ports)], [['pipe', 'r'], ['pipe', 'w']], $pipes);
        $this->output = $pipes[1];
        $this->port = (int) fgets($this->output);
        fwrite($pipes[0], $answer);
        fclose($pipes[0]);
    }

    public static function answer(string $body, string $status = '200 OK', string $headers = ''): string
    {
        return "HTTP/1.1 $status\r\n{$headers}Connection: close\r\n\r\n$body";
    }

    /** Whether somebody connected. */
    public function wasReached(): bool
    {
        $reached = trim((string) fgets($this->output)) === 'hit';
        fclose($this->output);
        proc_close($this->process);

        return $reached;
    }
}

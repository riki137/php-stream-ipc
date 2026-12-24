<?php
namespace StreamIpc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use StreamIpc\Message\LogMessage;
use StreamIpc\NativeIpcPeer;
use StreamIpc\Serialization\NativeMessageSerializer;
use StreamIpc\Tests\Fixtures\SimpleMessage;
use StreamIpc\Transport\FrameCodec;

final class NativeIpcPeerClosedStreamTest extends TestCase
{
    public function testClosedStreamDoesNotKeepTickBusy(): void
    {
        $peer = new NativeIpcPeer();
        $received = [];

        [$finished, $finishedRemote] = $this->pair();
        $session = $peer->createStreamSession($finished, $finished);
        $session->onMessage(function (SimpleMessage $m) use (&$received): void {
            $received[] = $m->text;
        });
        fwrite($finishedRemote, $this->frame('last words'));
        fclose($finishedRemote);

        [$running, $runningRemote] = $this->pair();
        $peer->createStreamSession($running, $running)->onMessage(function (SimpleMessage $m) use (&$received): void {
            $received[] = $m->text;
        });

        $peer->tick(0.01);
        $peer->tick(0.01);
        $this->assertSame(['last words'], $received);
        $this->assertNotContains($session, $this->sessions($peer));

        $this->assertTickWaits($peer);

        fwrite($runningRemote, $this->frame('still here'));
        $peer->tick(0.1);
        $this->assertSame(['last words', 'still here'], $received);
    }

    public function testTickWaitsWhenEveryStreamIsClosed(): void
    {
        $peer = new NativeIpcPeer();
        [$local, $remote] = $this->pair();
        $peer->createStreamSession($local, $local);
        fclose($remote);
        $peer->tick(0.01);

        $this->assertTickWaits($peer);
    }

    public function testSessionStaysUntilItsLastStreamCloses(): void
    {
        $peer = new NativeIpcPeer();
        [$out, $outRemote] = $this->pair();
        [$err, $errRemote] = $this->pair();
        $session = $peer->createStreamSession($out, $out, $err);
        $received = [];
        $session->onMessage(function (LogMessage $m) use (&$received): void {
            $received[] = $m->message;
        });

        fclose($outRemote);
        $peer->tick(0.01);
        fwrite($errRemote, 'fatal error');
        $peer->tick(0.1);
        $this->assertSame(['fatal error'], $received);

        fclose($errRemote);
        $peer->tick(0.1);
        $this->assertSame([], $this->sessions($peer));
    }

    public function testHalfWrittenFrameOfDeadPeerDoesNotHang(): void
    {
        $peer = new NativeIpcPeer();
        [$local, $remote] = $this->pair();
        $peer->createStreamSession($local, $local);
        fwrite($remote, substr($this->frame('never finished'), 0, -3));
        fclose($remote);

        $peer->tick(0.01);

        $this->assertSame([], $this->sessions($peer));
    }

    private function assertTickWaits(NativeIpcPeer $peer): void
    {
        $start = microtime(true);
        $peer->tick(0.05);
        $this->assertGreaterThan(0.04, microtime(true) - $start);
    }

    private function frame(string $text): string
    {
        return (new FrameCodec(new NativeMessageSerializer()))->pack(new SimpleMessage($text));
    }

    /** @return array{resource, resource} */
    private function pair(): array
    {
        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        $this->assertNotFalse($pair);
        return $pair;
    }

    /** @return array<mixed> */
    private function sessions(NativeIpcPeer $peer): array
    {
        return (new \ReflectionProperty($peer, 'sessions'))->getValue($peer);
    }
}

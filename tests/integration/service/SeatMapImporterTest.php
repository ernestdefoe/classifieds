<?php

namespace ErnestDefoe\Classifieds {
    // For these tests alone (each runs in a process of its own): names that
    // don't exist lead to this machine, and that address counts as public.
    function gethostbynamel(string $host): array|false
    {
        return match ($host) {
            'charts.invalid', 'files.invalid' => ['127.0.0.1'],
            'inside.invalid' => ['1.1.1.1', '10.0.0.1'],
            'azure.invalid' => ['168.63.129.16'],
            'shared.invalid' => ['100.64.0.1'],
            default => \gethostbynamel($host),
        };
    }

    function filter_var(mixed $value, int $filter = FILTER_DEFAULT, array|int $options = 0): mixed
    {
        return $value === '127.0.0.1' ? $value : \filter_var($value, $filter, $options);
    }
}

namespace ErnestDefoe\Classifieds\Tests\integration\service {
    use ErnestDefoe\Classifieds\SeatMapImporter;
    use ErnestDefoe\Classifieds\SeatMapImportException;
    use ErnestDefoe\Classifieds\Tests\integration\Listener;
    use Flarum\Testing\integration\TestCase;
    use PHPUnit\Framework\Attributes\DataProvider;
    use PHPUnit\Framework\Attributes\Test;

    /** Where the requests for a seating chart go, and how much is taken. */
    class SeatMapImporterTest extends TestCase
    {
        protected function setUp(): void
        {
            parent::setUp();

            $this->extension('flarum-tags', 'ernestdefoe-classifieds');
        }

        /** The width of the stored chart, or why there is none. */
        private function import(string $url): int|string
        {
            try {
                $stored = $this->app()->getContainer()->make(SeatMapImporter::class)->fromUrl($url);
            } catch (SeatMapImportException $e) {
                return $e->getMessage();
            }

            return $stored['width'];
        }

        private function chart(): string
        {
            ob_start();
            imagepng(imagecreatetruecolor(640, 480));

            return (string) ob_get_clean();
        }

        #[Test]
        public function a_chart_comes_over_the_address_that_was_checked()
        {
            $site = new Listener(Listener::answer($this->chart()), [0]);

            $this->assertSame(640, $this->import("http://charts.invalid:{$site->port}/map.png"));
            $this->assertTrue($site->wasReached());
        }

        #[Test]
        public function so_does_the_chart_behind_a_viewer_page()
        {
            $file = new Listener(Listener::answer($this->chart()), [0]);
            $page = new Listener(Listener::answer("<!doctype html><a href=\"http://files.invalid:{$file->port}/seating-chart.png\">"), [0]);

            $this->assertSame(640, $this->import("http://charts.invalid:{$page->port}/viewer"));
            $this->assertTrue($page->wasReached());
            $this->assertTrue($file->wasReached());
        }

        #[Test]
        public function a_redirect_to_a_public_address_is_followed()
        {
            $file = new Listener(Listener::answer($this->chart()), [0]);
            $site = new Listener(Listener::answer('', '302 Found', "Location: http://files.invalid:{$file->port}/map.png\r\n"), [0]);

            $this->assertSame(640, $this->import("http://charts.invalid:{$site->port}/map"));
            $this->assertTrue($file->wasReached());
        }

        public static function insideAddresses(): array
        {
            return [['http://10.0.0.1/a.png'], ['http://169.254.169.254/latest'], ['http://inside.invalid/a.png'], ['http://azure.invalid/a.png'], ['http://shared.invalid/a.png'], ['http://0177.0.0.1/a.png'], ['http://charts.invalid./a.png'], ['file:///etc/passwd']];
        }

        #[Test]
        #[DataProvider('insideAddresses')]
        public function no_way_leads_inside(string $inside)
        {
            $this->assertIsString($this->import($inside), 'directly');

            $site = new Listener(Listener::answer('', '302 Found', "Location: $inside\r\n"), [0]);
            $this->assertIsString($this->import("http://charts.invalid:{$site->port}/map"), 'by a redirect');

            // The chart a page names, when its site redirects inside.
            $file = new Listener(Listener::answer('', '302 Found', "Location: $inside\r\n"), [0]);
            $page = new Listener(Listener::answer("<!doctype html><a href=\"http://files.invalid:{$file->port}/seating-chart.png\">"), [0]);
            $begun = microtime(true);
            $this->assertIsString($this->import("http://charts.invalid:{$page->port}/viewer"), 'by a page');
            $this->assertTrue($file->wasReached());
            $this->assertLessThan(3, microtime(true) - $begun, 'It was refused, not tried');
        }

        #[Test]
        public function more_than_twelve_megabytes_are_not_taken()
        {
            $site = new Listener(Listener::answer($this->chart().str_repeat('x', 13 * 1024 * 1024)), [0]);

            $this->assertIsString($this->import("http://charts.invalid:{$site->port}/map.png"));
        }

        #[Test]
        public function redirects_end()
        {
            $url = 'http://files.invalid/never';
            for ($i = 0; $i < 5; $i++) {
                $site = new Listener(Listener::answer('', '302 Found', "Location: $url\r\n"), [0]);
                $url = "http://charts.invalid:{$site->port}/$i";
            }

            $this->assertIsString($this->import($url));
        }
    }
}

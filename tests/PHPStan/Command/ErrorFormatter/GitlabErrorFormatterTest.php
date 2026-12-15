<?php declare(strict_types = 1);

namespace PHPStan\Command\ErrorFormatter;

use Nette\Utils\Json;
use PHPStan\Analyser\Error;
use PHPStan\Command\AnalysisResult;
use PHPStan\Command\Output;
use PHPStan\File\SimpleRelativePathHelper;
use PHPStan\Testing\ErrorFormatterTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use function array_column;
use function count;
use function sprintf;

class GitlabErrorFormatterTest extends ErrorFormatterTestCase
{

	public static function dataFormatterOutputProvider(): iterable
	{
		yield [
			'No errors',
			0,
			0,
			0,
			'[]',
		];

		yield [
			'One file error',
			1,
			1,
			0,
			'[
    {
        "description": "Foo",
        "check_name": null,
        "fingerprint": "e0a574d36b15d48b3b745ebcac8a5b913023634838b50d2b7c68100a085fba4e",
        "severity": "major",
        "location": {
            "path": "with space/and unicode 😃/project/folder with unicode 😃/file name with \"spaces\" and unicode 😃.php",
            "lines": {
                "begin": 4
            }
        }
    }
]',
		];

		yield [
			'One generic error',
			1,
			0,
			1,
			'[
    {
        "description": "first generic error",
        "fingerprint": "53ed216d77c9a9b21d9535322457ca7d7b037d6596d76484b3481f161adfd96f",
        "severity": "major",
        "location": {
            "path": "",
            "lines": {
                "begin": 0
            }
        }
    }
]',
		];

		yield [
			'Multiple file errors',
			1,
			4,
			0,
			'[
    {
        "description": "Bar\nBar2",
        "check_name": null,
        "fingerprint": "892a2072d4c50889d89413cda330d412aea09357332a429803f87ef2ea917f4a",
        "severity": "major",
        "location": {
            "path": "with space/and unicode 😃/project/folder with unicode 😃/file name with \"spaces\" and unicode 😃.php",
            "lines": {
                "begin": 2
            }
        }
    },
    {
        "description": "Foo",
        "check_name": null,
        "fingerprint": "e0a574d36b15d48b3b745ebcac8a5b913023634838b50d2b7c68100a085fba4e",
        "severity": "major",
        "location": {
            "path": "with space/and unicode 😃/project/folder with unicode 😃/file name with \"spaces\" and unicode 😃.php",
            "lines": {
                "begin": 4
            }
        }
    },
    {
        "description": "Foo<Bar>",
        "check_name": null,
        "fingerprint": "afc75dec46c5bc2b2c9eb597dd0eb79c6d109e49151c7c607a358c487cb055fa",
        "severity": "major",
        "location": {
            "path": "with space/and unicode \ud83d\ude03/project/foo.php",
            "lines": {
                "begin": 1
            }
        }
    },
    {
        "description": "Bar\nBar2",
        "check_name": null,
        "fingerprint": "54b41f7dc015ea0deed117d085bb4305130f111761abc8e2b46a5775e957bd7f",
        "severity": "major",
        "location": {
            "path": "with space/and unicode \ud83d\ude03/project/foo.php",
            "lines": {
                "begin": 5
            }
        }
    }
]',
		];

		yield [
			'Multiple file errors, including error with line=null',
			1,
			5,
			0,
			'[
    {
        "description": "Bar\nBar2",
        "check_name": null,
        "fingerprint": "892a2072d4c50889d89413cda330d412aea09357332a429803f87ef2ea917f4a",
        "severity": "major",
        "location": {
            "path": "with space/and unicode 😃/project/folder with unicode 😃/file name with \"spaces\" and unicode 😃.php",
            "lines": {
                "begin": 2
            }
        }
    },
    {
        "description": "Foo",
        "check_name": null,
        "fingerprint": "e0a574d36b15d48b3b745ebcac8a5b913023634838b50d2b7c68100a085fba4e",
        "severity": "major",
        "location": {
            "path": "with space/and unicode 😃/project/folder with unicode 😃/file name with \"spaces\" and unicode 😃.php",
            "lines": {
                "begin": 4
            }
        }
    },
    {
        "description": "Bar\nBar2",
        "check_name": null,
        "fingerprint": "54b41f7dc015ea0deed117d085bb4305130f111761abc8e2b46a5775e957bd7f",
        "severity": "major",
        "location": {
            "path": "with space/and unicode \ud83d\ude03/project/foo.php",
            "lines": {
                "begin": 0
            }
        }
    },
    {
        "description": "Foo<Bar>",
        "check_name": null,
        "fingerprint": "afc75dec46c5bc2b2c9eb597dd0eb79c6d109e49151c7c607a358c487cb055fa",
        "severity": "major",
        "location": {
            "path": "with space/and unicode \ud83d\ude03/project/foo.php",
            "lines": {
                "begin": 1
            }
        }
    },
    {
        "description": "Bar\nBar2",
        "check_name": null,
        "fingerprint": "5a0d3e15dce467d6475541ebda4c353a6b4909068ca6effdadc264fdfc7741bf",
        "severity": "major",
        "location": {
            "path": "with space/and unicode \ud83d\ude03/project/foo.php",
            "lines": {
                "begin": 5
            }
        }
    }
]',
		];

		yield [
			'Multiple generic errors',
			1,
			0,
			2,
			'[
    {
        "description": "first generic error",
        "fingerprint": "53ed216d77c9a9b21d9535322457ca7d7b037d6596d76484b3481f161adfd96f",
        "severity": "major",
        "location": {
            "path": "",
            "lines": {
                "begin": 0
            }
        }
    },
    {
        "description": "second generic<error>",
        "fingerprint": "adc18b2c27b0ecad40aed7975b165cbe357f0cbba58582af91c0a2e7fa5d77ab",
        "severity": "major",
        "location": {
            "path": "",
            "lines": {
                "begin": 0
            }
        }
    }
]',
		];

		yield [
			'Multiple file, multiple generic errors',
			1,
			4,
			2,
			'[
    {
        "description": "Bar\nBar2",
        "check_name": null,
        "fingerprint": "892a2072d4c50889d89413cda330d412aea09357332a429803f87ef2ea917f4a",
        "severity": "major",
        "location": {
            "path": "with space/and unicode \ud83d\ude03/project/folder with unicode \ud83d\ude03/file name with \"spaces\" and unicode \ud83d\ude03.php",
            "lines": {
                "begin": 2
            }
        }
    },
    {
        "description": "Foo",
        "check_name": null,
        "fingerprint": "e0a574d36b15d48b3b745ebcac8a5b913023634838b50d2b7c68100a085fba4e",
        "severity": "major",
        "location": {
            "path": "with space/and unicode \ud83d\ude03/project/folder with unicode \ud83d\ude03/file name with \"spaces\" and unicode \ud83d\ude03.php",
            "lines": {
                "begin": 4
            }
        }
    },
    {
        "description": "Foo<Bar>",
        "check_name": null,
        "fingerprint": "afc75dec46c5bc2b2c9eb597dd0eb79c6d109e49151c7c607a358c487cb055fa",
        "severity": "major",
        "location": {
            "path": "with space/and unicode \ud83d\ude03/project/foo.php",
            "lines": {
                "begin": 1
            }
        }
    },
    {
        "description": "Bar\nBar2",
        "check_name": null,
        "fingerprint": "54b41f7dc015ea0deed117d085bb4305130f111761abc8e2b46a5775e957bd7f",
        "severity": "major",
        "location": {
            "path": "with space/and unicode \ud83d\ude03/project/foo.php",
            "lines": {
                "begin": 5
            }
        }
    },
    {
        "description": "first generic error",
        "fingerprint": "53ed216d77c9a9b21d9535322457ca7d7b037d6596d76484b3481f161adfd96f",
        "severity": "major",
        "location": {
            "path": "",
            "lines": {
                "begin": 0
            }
        }
    },
    {
        "description": "second generic<error>",
        "fingerprint": "adc18b2c27b0ecad40aed7975b165cbe357f0cbba58582af91c0a2e7fa5d77ab",
        "severity": "major",
        "location": {
            "path": "",
            "lines": {
                "begin": 0
            }
        }
    }
]',
		];

		yield [
			'File error with identifier',
			1,
			[5, 1],
			0,
			'[
    {
        "description": "Foobar\\\\Buz",
        "check_name": "foobar.buz",
        "fingerprint": "45d545e7238bf2f3f08ce01c2a7e72316c28904d2b066112fa80faeb8da4e020",
        "severity": "major",
        "location": {
            "path": "with space/and unicode \ud83d\ude03/project/foo.php",
            "lines": {
                "begin": 5
            }
        }
    }
]',
		];
	}

	/**
	 * @param array{int, int}|int $numFileErrors
	 */
	#[DataProvider('dataFormatterOutputProvider')]
	public function testFormatErrors(
		string $message,
		int $exitCode,
		array|int $numFileErrors,
		int $numGenericErrors,
		string $expected,
	): void
	{
		$formatter = new GitlabErrorFormatter(new SimpleRelativePathHelper('/data/folder'));

		$this->assertSame($exitCode, $formatter->formatErrors(
			$this->getAnalysisResult($numFileErrors, $numGenericErrors),
			$this->getOutput(),
		), sprintf('%s: response code do not match', $message));

		$this->assertJsonStringEqualsJsonString($expected, $this->getOutputContent(), sprintf('%s: output do not match', $message));
	}

	public function testFingerprintDoesNotDependOnBaseDirectory(): void
	{
		$this->assertSame(
			$this->getFingerprints('/builds/runner/0/group/project', [new Error('Foo', '/builds/runner/0/group/project/src/foo.php', 4)]),
			$this->getFingerprints('/builds/runner/1/group/project', [new Error('Foo', '/builds/runner/1/group/project/src/foo.php', 4)]),
		);
	}

	public function testFingerprintDoesNotDependOnLine(): void
	{
		$this->assertSame(
			$this->getFingerprints('/data/folder', [new Error('Foo', '/data/folder/foo.php', 4, identifier: 'foo.bar')]),
			$this->getFingerprints('/data/folder', [new Error('Foo', '/data/folder/foo.php', 10, identifier: 'foo.bar')]),
		);
	}

	public function testIdenticalErrorsInOneFileHaveDifferentFingerprints(): void
	{
		$fingerprints = $this->getFingerprints('/data/folder', [
			new Error('Foo', '/data/folder/foo.php', 4, identifier: 'foo.bar'),
			new Error('Foo', '/data/folder/foo.php', 10, identifier: 'foo.bar'),
		]);

		$this->assertCount(2, $fingerprints);
		$this->assertNotSame($fingerprints[0], $fingerprints[1]);
	}

	/**
	 * @param non-empty-list<Error> $errors
	 * @return non-empty-list<string>
	 */
	private function getFingerprints(string $baseDirectory, array $errors): array
	{
		$json = '';
		$output = $this->createMock(Output::class);
		$output->expects($this->once())
			->method('writeRaw')
			->willReturnCallback(static function (string $message) use (&$json): void {
				$json = $message;
			});

		$formatter = new GitlabErrorFormatter(new SimpleRelativePathHelper($baseDirectory));
		$formatter->formatErrors(
			new AnalysisResult($errors, [], [], [], [], false, null, true, 0, false, []),
			$output,
		);

		$fingerprints = array_column(Json::decode($json, Json::FORCE_ARRAY), 'fingerprint');
		$this->assertCount(count($errors), $fingerprints);

		return $fingerprints;
	}

}

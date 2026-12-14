<?php
namespace sys\Enrichment;

use ChiliPacFeatures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ChiliPacFeaturesTests extends TestCase {
	public function __construct(string $name) {
		parent::__construct($name);
		require_once __DIR__ . '/../../../../../code/web/sys/Enrichment/ChiliPacFeatures.php';
	}

	public function test_full_hasEveryFeature() : void {
		$this->assertSame(ChiliPacFeatures::ALL, array_keys(array_filter(ChiliPacFeatures::full())));
	}

	public function test_fromResponse_ignoresUnknownAndTurnsOffMissingFeatures() : void {
		$features = ChiliPacFeatures::fromResponse(200, ['data' => ['plan' => 'reviews', 'features' => ['reviews' => true, 'booklists' => false, 'new_feature' => true]]]);
		$this->assertSame(ChiliPacFeatures::ALL, array_keys($features));
		$this->assertSame(['reviews' => true], array_filter($features));
	}

	public static function unusableResponsesProvider() : array {
		$features = ['data' => ['features' => ['reviews' => true]]];
		return [
			'endpoint does not exist' => [404, ['message' => 'Not found']],
			'rejected key' => [401, ['message' => 'Unauthorized']],
			'server error' => [500, $features],
			'unreachable' => [0, null],
			'no features' => [200, ['data' => ['plan' => 'full']]],
		];
	}

	#[DataProvider('unusableResponsesProvider')]
	public function test_fromResponse_isNullWhenFeaturesAreNotKnown(int $responseCode, ?array $response) : void {
		$this->assertNull(ChiliPacFeatures::fromResponse($responseCode, $response));
	}

	public function test_fromStored() : void {
		$features = ChiliPacFeatures::fromResponse(200, ['data' => ['features' => ['reviews' => true]]]);
		$this->assertSame($features, ChiliPacFeatures::fromStored(json_encode($features)));
		$this->assertNull(ChiliPacFeatures::fromStored(null));
		$this->assertNull(ChiliPacFeatures::fromStored('not json'));
	}
}

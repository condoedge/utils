<?php 

use Illuminate\Database\Eloquent\Relations\Relation;

/* SELECT OPTIONS */
if (!function_exists("performSearchOptions")) {
	function performSearchOptions($scope, $nameColumn, $queryBuilder)
	{
		$search = request('search');

		$options = $queryBuilder->{$scope}($search)->limit(40)->get();

		return $options->pluck($nameColumn, 'id');
	}
}

if (!function_exists("performSearchOptions")) {
	function performRetrieveOption($model, $nameColumn = null)
	{
		if (!$model) {
			return [];
		}

		return [
			$model->id => $model->{$nameColumn ?: $model::SEARCHABLE_NAME_ATTRIBUTE},
		];
	}
}

/* MORPHS STRINGS */
if (!function_exists("getModelFromMorphable")) {
	function getModelFromMorphable($morphableType, $morphableId)
	{
		$modelClass = Relation::morphMap()[$morphableType] ?? $morphableType;
		return $modelClass::findOrFail($morphableId);
	}
}

if (!function_exists("performSearchOptions")) {
	function getModelFromMorphString($morphString, $delimiter = '|')
	{
		[$morphableType, $morphableId] = explode($delimiter, $morphString);

		return getModelFromMorphable($morphableType, $morphableId);
	}
}

if (!function_exists("teamIdsOwningModel")) {
	/**
	 * The team ids a model belongs to: a `ScopedToTeam` model states them, otherwise a plain
	 * `team_id` is read. Empty when the model carries no team, so a caller can treat it as unscoped.
	 */
	function teamIdsOwningModel($model): array
	{
		if ($model instanceof \Condoedge\Utils\Contracts\Security\ScopedToTeam) {
			return array_values(array_filter($model->getRelatedTeamIds()));
		}

		$teamId = $model->getAttribute('team_id');

		return $teamId ? [(int) $teamId] : [];
	}
}

if (!function_exists("authorizeTeamModelAccess")) {
	/**
	 * Abort 403 when the current user cannot reach a team-scoped model. Used where a model is loaded
	 * from a request id (a morphable file endpoint), so authentication alone is not enough. The team
	 * layer differs per host, so the verdict is the host user's `canAccessTeamData`; without that
	 * method, or for a model with no team, this is a no-op.
	 */
	function authorizeTeamModelAccess($model): void
	{
		if (!$model) {
			return;
		}

		$teamIds = teamIdsOwningModel($model);

		if (empty($teamIds)) {
			return;
		}

		$user = auth()->user();

		if (!$user || !method_exists($user, 'canAccessTeamData')) {
			return;
		}

		abort_unless($user->canAccessTeamData($teamIds), 403);
	}
}
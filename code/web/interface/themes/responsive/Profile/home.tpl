{strip}
	<div data-role="content">
		{if !empty($chiliPacFeatures.booklists)}
			<div data-chilifresh-component="my-latest-booklists" data-props='{ldelim}"recordSource":"{$chiliPacRecordSource|escape:javascript}","recordUrlComponent":"{$chiliPacRecordUrlComponent|escape:javascript}"{rdelim}'></div>
		{/if}
		{if !empty($chiliPacFeatures.activity)}
			<h1>{translate text="What's new?" isPublicFacing=true}</h1>
			<div data-chilifresh-component="profile-activity"></div>
		{/if}
	</div>
{/strip}

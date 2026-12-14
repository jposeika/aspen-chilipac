{strip}
	{if !empty($loggedIn)}
		<div id="profile-links" class="sidebar-links row">
			<div class="panel-group accordion" id="profile-link-accordion">
				<div class="panel active">
					<a data-toggle="collapse" href="#profilePanel" aria-label="{translate text='Profile Menu' inAttribute=true isPublicFacing=true}">
						<div class="panel-heading">
							<div class="panel-title">
								{translate text="My Profile" isPublicFacing=true}
							</div>
						</div>
					</a>
					<div id="profilePanel" class="panel-collapse collapse in">
						<div class="panel-body">
							{if !empty($chiliPacFeatures.booklists) || !empty($chiliPacFeatures.activity)}
								<div class="myAccountLink{if $activeProfilePage == 'home'} active{/if}">
									<a href="/Profile/Home">{translate text="Overview" isPublicFacing=true}</a>
								</div>
							{/if}
							{if !empty($chiliPacFeatures.booklists)}
								<div class="myAccountLink{if $activeProfilePage == 'booklists'} active{/if}">
									<a href="/Profile/Booklists">{translate text="Booklists" isPublicFacing=true}</a>
								</div>
							{/if}
							{if !empty($chiliPacFeatures.bookshelves)}
								<div class="myAccountLink{if $activeProfilePage == 'bookshelf'} active{/if}">
									<a href="/Profile/Bookshelf">{translate text="Bookshelf" isPublicFacing=true}</a>
								</div>
							{/if}
							<div class="myAccountLink{if $activeProfilePage == 'edit'} active{/if}">
								<a href="/Profile/Edit">{translate text="Edit Profile" isPublicFacing=true}</a>
							</div>
						</div>
					</div>
				</div>
				{if !empty($chiliPacFeatures.following)}
					<div class="panel active">
						<a data-toggle="collapse" href="#followedUsersPanel" aria-label="{translate text='Users I Follow' inAttribute=true isPublicFacing=true}">
							<div class="panel-heading">
								<div class="panel-title">
									{translate text="Users I Follow" isPublicFacing=true}
								</div>
							</div>
						</a>
						<div id="followedUsersPanel" class="panel-collapse collapse in">
							<div class="panel-body">
								<div data-chilifresh-component="sidebar-users" data-props='{ldelim}"list":"followed"{rdelim}'></div>
							</div>
						</div>
					</div>
					<div class="panel active">
						<a data-toggle="collapse" href="#followedItemsPanel" aria-label="{translate text='Items I Follow' inAttribute=true isPublicFacing=true}">
							<div class="panel-heading">
								<div class="panel-title">
									{translate text="Items I Follow" isPublicFacing=true}
								</div>
							</div>
						</a>
						<div id="followedItemsPanel" class="panel-collapse collapse in">
							<div class="panel-body">
								<div data-chilifresh-component="sidebar-items" data-props='{ldelim}"list":"followed","recordSource":"{$chiliPacRecordSource|escape:javascript}","recordUrlComponent":"{$chiliPacRecordUrlComponent|escape:javascript}"{rdelim}'></div>
							</div>
						</div>
					</div>
				{/if}
				{if !empty($chiliPacFeatures.recommendations)}
					<div class="panel active">
						<a data-toggle="collapse" href="#recommendedUsersPanel" aria-label="{translate text='Recommended Users' inAttribute=true isPublicFacing=true}">
							<div class="panel-heading">
								<div class="panel-title">
									{translate text="Recommended Users" isPublicFacing=true}
								</div>
							</div>
						</a>
						<div id="recommendedUsersPanel" class="panel-collapse collapse in">
							<div class="panel-body">
								<div data-chilifresh-component="sidebar-users" data-props='{ldelim}"list":"recommended"{rdelim}'></div>
							</div>
						</div>
					</div>
					<div class="panel active">
						<a data-toggle="collapse" href="#recommendedItemsPanel" aria-label="{translate text='Recommended Items' inAttribute=true isPublicFacing=true}">
							<div class="panel-heading">
								<div class="panel-title">
									{translate text="Recommended Items" isPublicFacing=true}
								</div>
							</div>
						</a>
						<div id="recommendedItemsPanel" class="panel-collapse collapse in">
							<div class="panel-body">
								<div data-chilifresh-component="sidebar-items" data-props='{ldelim}"list":"recommended","recordSource":"{$chiliPacRecordSource|escape:javascript}","recordUrlComponent":"{$chiliPacRecordUrlComponent|escape:javascript}"{rdelim}'></div>
							</div>
						</div>
					</div>
				{/if}
			</div>
		</div>
	{/if}
{/strip}

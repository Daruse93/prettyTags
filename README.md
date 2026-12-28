# Pretty Tags for Modx Revolution


## Quick start
* Install package
* Add resource for tags and set it's id in system setting `prettytags_resource_id`
* Disable cache in resource tags in settings
* Create TV for tags with type `prettytags` for resource pages
* Create tags in Pretty Tags admin page

### Tags page
Pretty Tags normalizes aliases on creation and when an alias is changed. If the alias field is blank, it uses the tag name. An alias already assigned to another tag is rejected, including aliases belonging to inactive tags. Renaming a tag preserves its saved alias when the alias field is left as it was.

For existing sites, configure permanent redirects separately when you change published aliases.

Tags page catch tags in format `https://yoursite/your-page-tags-url/some-tag`

You can set next placeholder in template:
```
[[+pretty_tags_id]]     
[[+pretty_tags_alias]]  
[[+pretty_tags_name]]   
[[+pretty_tags_description]]
```

For get resource with tags you can use pdoTools or another, like this:
```
[[!pdoResources?
    &parents=`3`
    &includeTVs=`tags`
    &tpl=`@INLINE <p>[[+pagetitle]]</p>`
    &where=`["FIND_IN_SET('[[+pretty_tags_id]]', tags) > 0"]`
]]
```

### One resource
For getting resource's tags, you need use snippet `prettyTagsResource`
Like this:
```
[[!prettyTagsResource?
    &limit=`0`
    &input=`[[*tags]]`
]]
```
##### Tpl props:
```
[[+id]] - id tag
[[+name]] - name tag
[[+alias]] - alias tag
[[+description]] - description tag
[[+status]] - status included tag (0 or 1)
[[+url]] - full url to page tags (Need add id tag page in system settings!)
```
### Tag Cloud
The cloud counts tags across eligible resources before applying the tag limit. It excludes inactive tags. Use `limit=0` to show all matching tags.

For tag cloud you need use snippet `prettyTagsCloud`, like this:
```
[[!prettyTagsCloud?
    &tvId=`1`
    &tpl=`tpl.prettyTags.item`
    &sortby=`name`
    &sortdir=`ASC`
    &limit=`10`
]]
```
##### Tpl props:
```
[[+id]] - id tag
[[+name]] - name tag
[[+alias]] - alias tag
[[+description]] - description tag
[[+status]] - status included tag (0 or 1)
[[+url]] - full url to page tags (Need add id tag page in system settings!)
[[+count]] - count uses in resources
```

## Tests

Run the suites from the repository root using PHP CLI.

```sh
php tests/alias-processors.php
php tests/router.php
php tests/snippets.php
php tests/localization.php
```

The tests use the package's processors, plugin and router with a simulated MODX instance. They require no MODX installation or database.

## Build the transport package

Place a disposable copy of this repository in a subdirectory of a local MODX Revolution 2.8 installation. Update the package version in `_build/config.inc.php` and the changelog in `core/components/prettytags/docs/changelog.txt`.

```sh
php _build/build.php
```

The archive is written to the MODX instance's `core/packages/` directory. The build regenerates the model in the source copy. Test the resulting `.transport.zip` in Package Management before publishing it.

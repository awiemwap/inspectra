<?php
return [
    'title'=>'Patrol & field application','patrol'=>'Safety patrol','enable_patrol'=>'Enable patrol for Inspectors',
    'patrol_help'=>'Ordered route uses active asset QR and geofence. Server validates time and location; new routes apply to the next patrol.',
    'min_minutes'=>'Minimum duration (minutes)','max_minutes'=>'Maximum duration (minutes)','gap'=>'Minimum checkpoint interval (seconds)',
    'checkpoints'=>'Ordered checkpoints','checkpoint_help'=>'Choose up to 30 different assets from the first 1,000 active QR assets. Each asset requires a geofence before patrol is enabled.',
    'choose_asset'=>'Choose asset','add'=>'Add checkpoint','remove'=>'Remove','photo_policy'=>'Evidence photos',
    'photo_help'=>'New Android photos are limited to 100,000 bytes, stamped with server UTC time and counted against plan storage. Inspection photos awaiting approval are not automatically deleted. Retention changes apply to new photos.',
    'require_photo'=>'Require a photo at each patrol checkpoint','photo_days'=>'New photo retention (days)',
    'announcement'=>'Android scrolling announcement','show_announcement'=>'Show announcement','announcement_help'=>'Up to 250 characters, plain text, no confidential information. Displayed when the app fetches current settings.',
    'save'=>'Save settings','saved'=>'Field settings saved.','reload'=>'Reload',
    'invalid_route'=>'Route, geofence, duration or plan entitlement is invalid.','invalid_announcement'=>'Announcement is empty or plan does not allow the app.',
    'invalid_photo'=>'Invalid photo or exceeds 100 KB.','history'=>'Patrol history','history_help'=>'Latest 50 tenant patrols; UTC times. Records do not guarantee an entire area was inspected.',
    'checked'=>'Recorded checkpoints','completed'=>'Completed','expired'=>'Expired','cancelled'=>'Cancelled','active'=>'In progress','detail'=>'Details',
    'close'=>'Close details','no_patrols'=>'No patrols yet.','no_checks'=>'No checkpoints recorded.','distance'=>'Distance','accuracy'=>'Accuracy','photo_deleted'=>'Photo removed under retention policy; hash and record remain.',
];

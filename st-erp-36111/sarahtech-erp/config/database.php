<?php
return ['default'=>'sqlite','connections'=>[
    'sqlite'=>[
        'driver'=>'sqlite','url'=>null,'database'=>base_path('storage/erp-live/master.sqlite'),
        'prefix'=>'','foreign_key_constraints'=>true,'busy_timeout'=>6000,'transaction_mode'=>'IMMEDIATE',
        'options'=>[PDO::SQLITE_ATTR_OPEN_FLAGS=>PDO::SQLITE_OPEN_READWRITE],
    ]
]];

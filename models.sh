#!/bin/bash

./yii gii/model --color=0 --interactive=0 --overwrite=1 '--tableName=*'

./vendor/bin/phpcbf -p models

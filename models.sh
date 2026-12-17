#!/bin/bash

set -eu

./yii gii/model --color=0 --interactive=0 --overwrite=1 '--tableName=*'

# phpcbf exits with 1 when it has fixed the files
./vendor/bin/phpcbf -p models || [ $? -eq 1 ]

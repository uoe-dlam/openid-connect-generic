pipeline {
    agent any
    options {
        timestamps()
        skipDefaultCheckout(true)
        disableConcurrentBuilds()
    }

    environment {
        PLUGIN_SLUG = 'daggerhart-openid-connect-generic'
		GIT_SLUG = 'openid-connect-generic'
        CREDENTIAL_ID = 'git-token-releases-openid'
        VERSION  = "${env.TAG_NAME?.replaceFirst('^v', '') ?: ''}"
		WORDPRESS_ABSPATH = "${env.WORKSPACE}/wp/"
		WP_MULTISITE = 1
    }

    stages {
        stage('Clean workspace') {
            steps { deleteDir() }
        }

        stage('Checkout') {
            steps { checkout scm }
        }

		stage('Static Analysis') {
			when {
                beforeAgent true
                buildingTag()
            }
			agent {
				docker {
					image 'composer:2'
					reuseNode true
				}
			}
			steps {
				sh '''
					composer install --no-interaction --prefer-dist --no-progress
					composer run-script analyze
				'''
			}
		}

        stage('Run phpcs') {
            when {
                beforeAgent true
                buildingTag()
            }
            agent {
                docker {
                    image 'composer:2'
                    reuseNode true
                }
            }
            steps {
                sh '''
                    composer install --no-interaction --prefer-dist --no-progress
                    ./vendor/bin/phpcs --extensions=php --ignore=vendor/,.git/ .
                '''
            }
        }

		stage('Unit Tests') {
			when {
                beforeAgent true
                buildingTag()
            }
			agent {
				docker {
					image 'composer:2'
					reuseNode true
				}
			}
			steps {
				sh '''
					composer require johnpbloch/wordpress-core:7.2.* php-stubs/wordpress-stubs:7.2.* wp-phpunit/wp-phpunit:7.2.* phpstan/phpstan:^2.0 phpstan/phpstan-deprecation-rules:^2.0 szepeviktor/phpstan-wordpress:^2.0 --dev --prefer-source --update-with-all-dependencies --no-interaction --no-progress
            		composer install --prefer-dist --no-interaction --no-progress
					composer phpunit
				'''
			}
		}


		stage('Set up composer no dev') {
            when {
                beforeAgent true
                buildingTag()
            }
            agent {
                docker {
                    image 'composer:2'
                    reuseNode true
                }
            }
            steps {
                sh '''
                    composer install --no-interaction --prefer-dist --no-progress --no-dev --optimize-autoloader
                '''
            }
        }

        stage('Create Zip') {
            when { buildingTag() }
            steps {
                script {
                    sh """
                        rm -f ${PLUGIN_SLUG}.zip
                        docker run --rm -v "\$(pwd)":/app -w /app alpine sh -c "
                            apk add --no-cache zip rsync &&
                            mkdir -p /tmp/${PLUGIN_SLUG} &&
                            rsync -av --stats --exclude-from='.rsync-exclude' ./ /tmp/${PLUGIN_SLUG}/ &&
                            cd /tmp && zip -rq /app/${PLUGIN_SLUG}.zip ${PLUGIN_SLUG}
                        "
                    """
                }
            }
        }

        stage('Create release') {
            when { buildingTag() }
            steps {
                script {
                    def releaseNotes = sh(
                        script: """
                            awk -v ver="[${VERSION}]" '
                                index(\$0, "## " ver) == 1 { flag=1; next }
                                /^## \\[/ { flag=0 }
                                flag
                            ' UOE-DLAM-CHANGELOG.md
                        """,
                        returnStdout: true
                    ).trim()

                    if (!releaseNotes) {
                        releaseNotes = "Release ${env.TAG_NAME}."
                    }

                    createGitHubRelease(
                        credentialId: "${CREDENTIAL_ID}",
                        repository: "uoe-dlam/${GIT_SLUG}",
                        tag: "${env.TAG_NAME}",
                        name: "${env.TAG_NAME}",
                        commitish: 'main',
                        bodyText: releaseNotes,
                        generateReleaseNotes: true,
                        draft: false,
                        prerelease: false
                    )
                }
            }
        }

        stage('Upload and attach to release') {
            when { buildingTag() }
            steps {
                uploadGithubReleaseAsset(
                    credentialId: "${CREDENTIAL_ID}",
                    repository: "uoe-dlam/${GIT_SLUG}",
                    tagName: "${env.TAG_NAME}",
                    uploadAssets: [
                        [filePath: "${PLUGIN_SLUG}.zip"]
                    ],
                    overwrite: true
                )
            }
        }
    }

    post {
        always {
            sh 'docker run --rm -v "$(pwd)":/app -w /app alpine rm -rf vendor || true'
            sh "rm -f ${PLUGIN_SLUG}.zip"

            cleanWs(
                deleteDirs: true,
                notFailBuild: true,
                disableDeferredWipeout: true,
            )
        }
        success {
            echo "Release created!"
        }
        failure {
            echo "Release failed to create!"
        }
    }
}

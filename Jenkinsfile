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
    }

    stages {
        stage('Clean workspace') {
            steps { deleteDir() }
        }

        stage('Checkout') {
            steps { checkout scm }
        }

		stage('Static Analysis') {
			agent {
				docker {
					image 'php:8.2-cli'
					reuseNode true
					args '-v /tmp/composer-cache:/tmp/composer-cache'
				}
			}
			environment {
				WP_MULTISITE = '1'
				COMPOSER_VERSION = '2.6.6'
				COMPOSER_CACHE_DIR = '/tmp/composer-cache'
				COMPOSER_NO_INTERACTION = '1'
				COMPOSER_PROCESS_TIMEOUT = '0'
				COMPOSER_HOME = '/tmp/composer-home'
			}
			steps {
				sh '''
					set -e
					apt-get update -qq && apt-get install -y -qq --no-install-recommends git unzip curl
					mkdir -p "$COMPOSER_CACHE_DIR" "$COMPOSER_HOME" /tmp/bin
					curl -sS https://getcomposer.org | php -- --version="${COMPOSER_VERSION}" --install-dir=/tmp/bin --filename=composer
					export PATH="/tmp/bin:$PATH"

					php -v
					composer --version
					composer install --prefer-dist
					composer run-script analyze
				'''
			}
		}

        stage('Run phpcs and composer') {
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

pipeline {
    agent any
    options {
        timestamps()
        skipDefaultCheckout(true)
        disableConcurrentBuilds()
    }

    environment {
        PLUGIN_SLUG = 'ed-sso'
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
                            rsync -a --stats --exclude='.git*' --exclude='Jenkinsfile' --exclude='phpcs*' --exclude='README*' --exclude='CHANGELOG*' --exclude='composer.*' ./ /tmp/${PLUGIN_SLUG}/ &&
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
                            ' CHANGELOG.md
                        """,
                        returnStdout: true
                    ).trim()

                    if (!releaseNotes) {
                        releaseNotes = "Release ${env.TAG_NAME}."
                    }

                    createGitHubRelease(
                        credentialId: "${CREDENTIAL_ID}",
                        repository: "uoe-dlam/${PLUGIN_SLUG}",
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
                    repository: "uoe-dlam/${PLUGIN_SLUG}",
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

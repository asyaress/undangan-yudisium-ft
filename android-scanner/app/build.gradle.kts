import java.util.Properties

plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
    id("org.jetbrains.kotlin.plugin.compose")
    id("org.jetbrains.kotlin.plugin.serialization")
    id("com.google.devtools.ksp")
}

android {
    namespace = "id.unmul.ft.yudisium.scanner"
    compileSdk = 35

    defaultConfig {
        applicationId = "id.unmul.ft.yudisium.scanner"
        minSdk = 24
        targetSdk = 35
        versionCode = 10
        versionName = "1.4.1"
        vectorDrawables.useSupportLibrary = true
        // Default produksi. Uji lokal: -PscannerServerUrl=http://10.0.2.2:8081 (JANGAN dibagikan).
        val serverUrl = (project.findProperty("scannerServerUrl") as String?) ?: "https://undangan-yudisium.ft.unmul.ac.id"
        buildConfigField("String", "SERVER_URL", "\"$serverUrl\"")
    }

    // Kunci upload Play Store: android-scanner/keystore.properties + upload-keystore.jks (tidak di-commit).
    val keystoreProps = Properties().apply {
        val f = rootProject.file("keystore.properties")
        if (f.exists()) f.inputStream().use { load(it) }
    }
    val playUpload = project.findProperty("playUpload") == "true"
    signingConfigs {
        create("upload") {
            if (!keystoreProps.isEmpty) {
                storeFile = rootProject.file(keystoreProps.getProperty("storeFile"))
                storePassword = keystoreProps.getProperty("storePassword")
                keyAlias = keystoreProps.getProperty("keyAlias")
                keyPassword = keystoreProps.getProperty("keyPassword")
            }
        }
    }

    buildTypes {
        release {
            // R8 + buang resource tak terpakai: APK jauh lebih kecil, start lebih cepat.
            isMinifyEnabled = true
            isShrinkResources = true
            // HP panitia semua ARM; buang native lib x86 dari ML Kit.
            // (-PscannerAllAbis=true untuk uji di emulator x86_64.)
            if (project.findProperty("scannerAllAbis") != "true") {
                ndk { abiFilters += listOf("arm64-v8a", "armeabi-v7a") }
            }
            // Release unsigned tidak bisa di-install; debug signing untuk distribusi APK panitia internal.
            // Play Store (-PplayUpload=true): kunci upload. APK pasang manual: tetap debug key
            // supaya HP panitia yang sudah terpasang bisa update tanpa uninstall.
            signingConfig = if (playUpload) {
                check(!keystoreProps.isEmpty) { "keystore.properties tidak ada: kunci upload Play belum disiapkan." }
                signingConfigs.getByName("upload")
            } else {
                signingConfigs.getByName("debug")
            }
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro",
            )
        }
    }

        compileOptions {
            sourceCompatibility = JavaVersion.VERSION_17
            targetCompatibility = JavaVersion.VERSION_17
            isCoreLibraryDesugaringEnabled = true
        }

    kotlinOptions {
        jvmTarget = "17"
    }

    buildFeatures {
        compose = true
        buildConfig = true
    }

    packaging {
        resources.excludes += "/META-INF/{AL2.0,LGPL2.1}"
    }
}

dependencies {
    coreLibraryDesugaring("com.android.tools:desugar_jdk_libs:2.1.4")
    val composeBom = platform("androidx.compose:compose-bom:2024.12.01")
    implementation(composeBom)
    implementation("androidx.compose.ui:ui")
    implementation("androidx.compose.ui:ui-tooling-preview")
    implementation("androidx.compose.foundation:foundation")
    implementation("androidx.compose.animation:animation")
    implementation("androidx.compose.material3:material3")
    implementation("androidx.compose.material:material-icons-extended")
    debugImplementation("androidx.compose.ui:ui-tooling")

    implementation("androidx.core:core-ktx:1.15.0")
    implementation("androidx.activity:activity-compose:1.9.3")
    implementation("androidx.lifecycle:lifecycle-runtime-ktx:2.8.7")
    implementation("androidx.lifecycle:lifecycle-viewmodel-ktx:2.8.7")
    implementation("androidx.lifecycle:lifecycle-viewmodel-compose:2.8.7")
    implementation("androidx.lifecycle:lifecycle-runtime-compose:2.8.7")
    implementation("androidx.datastore:datastore-preferences:1.1.1")

    implementation("androidx.room:room-runtime:2.6.1")
    implementation("androidx.room:room-ktx:2.6.1")
    ksp("androidx.room:room-compiler:2.6.1")

    implementation("com.squareup.retrofit2:retrofit:2.11.0")
    implementation("com.squareup.okhttp3:okhttp:4.12.0")
    implementation("com.squareup.okhttp3:logging-interceptor:4.12.0")
    implementation("com.jakewharton.retrofit:retrofit2-kotlinx-serialization-converter:1.0.0")
    implementation("org.jetbrains.kotlinx:kotlinx-serialization-json:1.7.3")

    implementation("androidx.camera:camera-core:1.4.1")
    implementation("androidx.camera:camera-camera2:1.4.1")
    implementation("androidx.camera:camera-lifecycle:1.4.1")
    implementation("androidx.camera:camera-view:1.4.1")
    implementation("com.google.mlkit:barcode-scanning:17.3.0")
}

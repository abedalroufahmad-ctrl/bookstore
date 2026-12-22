pluginManagement {
    // The Flutter SDK included build compiles against AGP 9.1.1, which is not
    // published. Pin it to 9.1.0 before that build is configured. A property in
    // gradle.properties is not visible to the included build.
    val agpOverride = HashMap(settings.startParameter.projectProperties)
    agpOverride["flutter.internal.agpVersion"] = "9.1.0"
    settings.startParameter.setProjectProperties(agpOverride)

    val flutterSdkPath =
        run {
            val properties = java.util.Properties()
            file("local.properties").inputStream().use { properties.load(it) }
            val flutterSdkPath = properties.getProperty("flutter.sdk")
            require(flutterSdkPath != null) { "flutter.sdk not set in local.properties" }
            flutterSdkPath
        }

    includeBuild("$flutterSdkPath/packages/flutter_tools/gradle")

    repositories {
        google()
        mavenCentral()
        gradlePluginPortal()
    }
}

plugins {
    id("dev.flutter.flutter-plugin-loader") version "1.0.0"
    id("com.android.application") version "9.1.0" apply false
    id("org.jetbrains.kotlin.android") version "2.4.0" apply false
}

include(":app")
